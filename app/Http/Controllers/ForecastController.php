<?php

namespace App\Http\Controllers;

use App\Models\AgriculturalInput;
use App\Models\Farm;
use App\Models\ForecastRun;
use App\Models\HarvestRecord;
use App\Models\ProductionExpense;
use App\Models\PsaSugarcaneBenchmark;
use App\Models\User;
use App\Services\AiAdvisoryService;
use App\Services\CsvExportService;
use App\Services\ProductionMetricsService;
use App\Services\SarimaForecastService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ForecastController extends Controller
{
    public function __construct(
        private readonly SarimaForecastService $sarimaService,
        private readonly AiAdvisoryService $aiAdvisoryService,
        private readonly ProductionMetricsService $metricsService,
        private readonly CsvExportService $csvExportService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $farms = Farm::query()
            ->accessibleBy($user)
            ->orderBy('name')
            ->get(['id', 'farm_code', 'name']);

        $recentRuns = ForecastRun::query()
            ->accessibleBy($user)
            ->with(['user:id,name', 'farm:id,farm_code,name'])
            ->latest()
            ->take(10)
            ->get();

        $activeRun = $recentRuns->first();

        // Smart automatic forecasting:
        // 1. Auto-generate an initial forecast if no run exists yet.
        // 2. Auto-refresh if the latest database run is stale because new harvest/expense records were logged.
        $autoRefreshed = false;
        $autoRefreshSummary = null;
        if ($this->shouldAutoGenerate($user, $activeRun)) {
            $previousRun = $activeRun;
            $autoTarget = $activeRun?->target_metric ?? ForecastRun::METRIC_HARVEST_MT;
            $autoFreq = $activeRun?->frequency ?? ForecastRun::FREQ_MONTHLY;
            $autoHorizon = $activeRun?->horizon ?? 6;
            $autoScope = $activeRun?->farm_id ? (string) $activeRun->farm_id : '';

            try {
                $activeRun = $this->createForecastRun($user, $autoTarget, $autoScope, $autoFreq, $autoHorizon);
                $recentRuns = ForecastRun::query()
                    ->accessibleBy($user)
                    ->with(['user:id,name', 'farm:id,farm_code,name'])
                    ->latest()
                    ->take(10)
                    ->get();
                $autoRefreshed = true;

                if ($previousRun !== null) {
                    $autoRefreshSummary = $this->buildAutoRefreshSummary($user, $previousRun, $activeRun);
                }
            } catch (RuntimeException) {
                // Keep existing run or empty state cleanly if insufficient historical periods exist yet
            }
        }

        return view('forecasts.index', [
            'farms' => $farms,
            'recentRuns' => $recentRuns,
            'activeRun' => $activeRun,
            'autoRefreshed' => $autoRefreshed,
            'autoRefreshSummary' => $autoRefreshSummary,
            'metrics' => ForecastRun::METRICS,
            'frequencies' => ForecastRun::FREQUENCIES,
            'hasPsaBenchmark' => PsaSugarcaneBenchmark::query()
                ->where('dataset_code', PsaSugarcaneBenchmark::DATASET_REGION_VI)
                ->exists(),
            'geminiConfigured' => trim((string) config('services.gemini.api_key', '')) !== '',
        ]);
    }

    public function show(Request $request, ForecastRun $forecastRun): View
    {
        $user = $request->user();

        abort_unless(
            ForecastRun::query()->accessibleBy($user)->whereKey($forecastRun->id)->exists(),
            403
        );

        $farms = Farm::query()
            ->accessibleBy($user)
            ->orderBy('name')
            ->get(['id', 'farm_code', 'name']);

        $recentRuns = ForecastRun::query()
            ->accessibleBy($user)
            ->with(['user:id,name', 'farm:id,farm_code,name'])
            ->latest()
            ->take(10)
            ->get();

        return view('forecasts.index', [
            'farms' => $farms,
            'recentRuns' => $recentRuns,
            'activeRun' => $forecastRun->load(['user:id,name', 'farm:id,farm_code,name']),
            'autoRefreshed' => false,
            'autoRefreshSummary' => null,
            'metrics' => ForecastRun::METRICS,
            'frequencies' => ForecastRun::FREQUENCIES,
            'hasPsaBenchmark' => PsaSugarcaneBenchmark::query()
                ->where('dataset_code', PsaSugarcaneBenchmark::DATASET_REGION_VI)
                ->exists(),
            'geminiConfigured' => trim((string) config('services.gemini.api_key', '')) !== '',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'target_metric' => ['required', Rule::in(array_keys(ForecastRun::METRICS))],
            'scope' => ['nullable', 'string', 'max:64'],
            'frequency' => ['required', Rule::in(array_keys(ForecastRun::FREQUENCIES))],
            'horizon' => ['required', 'integer', 'min:3', 'max:24'],
        ]);

        try {
            $run = $this->createForecastRun(
                $user,
                $validated['target_metric'],
                (string) ($validated['scope'] ?? ''),
                $validated['frequency'],
                (int) $validated['horizon'],
            );

            return redirect()
                ->route('forecasts.show', $run)
                ->with('fresh_ai', true)
                ->with('success', "Forecast generated using {$run->model_used}.");
        } catch (RuntimeException $e) {
            return redirect()
                ->route('forecasts.index')
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function regenerateAi(Request $request, ForecastRun $forecastRun): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        abort_unless(
            ForecastRun::query()->accessibleBy($user)->whereKey($forecastRun->id)->exists(),
            403
        );

        $sarimaResult = [
            'model_used' => $forecastRun->model_used,
            'is_fallback' => $forecastRun->is_fallback,
            'historical_series' => $forecastRun->historical_series ?? [],
            'forecast_series' => $forecastRun->forecast_series ?? [],
            'metrics' => $forecastRun->metrics ?? [],
        ];

        $aiContext = $this->buildAiContext($user, $forecastRun->data_source === ForecastRun::SOURCE_PSA_BENCHMARK);

        $aiInsights = $this->aiAdvisoryService->generateInsights(
            $sarimaResult,
            $forecastRun->target_metric,
            $forecastRun->frequency,
            $forecastRun->source_label,
            $aiContext,
            app()->getLocale()
        );

        $generatedAt = Carbon::now();
        $forecastRun->update([
            'ai_provider' => $aiInsights['provider'],
            'ai_model' => $aiInsights['model'],
            'ai_latency_ms' => $aiInsights['latency_ms'],
            'ai_generated_at' => $generatedAt,
            'ai_summary' => $aiInsights['summary'],
            'ai_recommendations' => $aiInsights['recommendations'],
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'provider' => $aiInsights['provider'],
                'model' => $aiInsights['model'],
                'latency_ms' => $aiInsights['latency_ms'],
                'generated_at' => $generatedAt->format('M d, Y h:i A'),
                'summary' => $aiInsights['summary'],
                'recommendations' => $aiInsights['recommendations'],
            ]);
        }

        return redirect()
            ->route('forecasts.show', $forecastRun)
            ->with('fresh_ai', true)
            ->with('success', 'AI insights regenerated.');
    }

    public function askAi(Request $request, ForecastRun $forecastRun): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            ForecastRun::query()->accessibleBy($user)->whereKey($forecastRun->id)->exists(),
            403
        );

        $validated = $request->validate([
            'question' => ['required', 'string', 'min:3', 'max:300'],
        ]);

        $reply = $this->aiAdvisoryService->answerQuestion(
            $forecastRun,
            trim($validated['question']),
            app()->getLocale()
        );

        return response()->json([
            'provider' => $reply['provider'],
            'model' => $reply['model'],
            'latency_ms' => $reply['latency_ms'],
            'generated_at' => Carbon::now()->format('h:i A'),
            'answer' => $reply['answer'],
        ]);
    }

    public function print(Request $request, ForecastRun $forecastRun): View
    {
        $user = $request->user();

        abort_unless(
            ForecastRun::query()->accessibleBy($user)->whereKey($forecastRun->id)->exists(),
            403
        );

        return view('forecasts.print', [
            'run' => $forecastRun->load(['user:id,name', 'farm:id,farm_code,name']),
            'generatedAt' => Carbon::now(),
            'generatedBy' => $user,
        ]);
    }

    public function exportCsv(Request $request, ForecastRun $forecastRun): StreamedResponse
    {
        $user = $request->user();

        abort_unless(
            ForecastRun::query()->accessibleBy($user)->whereKey($forecastRun->id)->exists(),
            403
        );

        $unit = $forecastRun->unitShort();
        $rows = [];

        foreach ($forecastRun->historical_series ?? [] as $point) {
            $rows[] = [
                'Historical Actual',
                (string) ($point['period'] ?? ''),
                number_format((float) ($point['value'] ?? 0), 2, '.', ''),
                '',
                '',
                $unit,
                $forecastRun->model_used,
                $forecastRun->source_label,
            ];
        }

        foreach ($forecastRun->forecast_series ?? [] as $point) {
            $rows[] = [
                'SARIMA Forecast',
                (string) ($point['period'] ?? ''),
                number_format((float) ($point['forecast'] ?? 0), 2, '.', ''),
                number_format((float) ($point['lower'] ?? 0), 2, '.', ''),
                number_format((float) ($point['upper'] ?? 0), 2, '.', ''),
                $unit,
                $forecastRun->model_used,
                $forecastRun->source_label,
            ];
        }

        $filename = sprintf(
            'canetrack_forecast_run_%d_%s_%s.csv',
            $forecastRun->id,
            $forecastRun->target_metric,
            $forecastRun->frequency
        );

        return $this->csvExportService->download(
            $filename,
            [
                'Record Type',
                'Period',
                'Actual / Predicted Value',
                'Low Estimate (95% CI)',
                'High Estimate (95% CI)',
                'Unit',
                'Model Used',
                'Data Scope',
            ],
            $rows
        );
    }

    public function destroy(Request $request, ForecastRun $forecastRun): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $forecastRun->delete();

        return redirect()
            ->route('forecasts.index')
            ->with('success', 'Forecast run deleted.');
    }

    private function createForecastRun(
        User $user,
        string $requestedMetric,
        string $scope,
        string $requestedFrequency,
        int $horizon,
    ): ForecastRun {
        $isPsaBenchmark = $scope === PsaSugarcaneBenchmark::DATASET_REGION_VI;

        $farm = null;
        $farmId = null;

        if (! $isPsaBenchmark && $scope !== '' && ctype_digit($scope)) {
            $farm = Farm::query()
                ->accessibleBy($user)
                ->findOrFail((int) $scope);
            $farmId = $farm->id;
        }

        if ($isPsaBenchmark) {
            $targetMetric = ForecastRun::METRIC_HARVEST_MT;
            $frequency = ForecastRun::FREQ_QUARTERLY;
            $dataSource = ForecastRun::SOURCE_PSA_BENCHMARK;
            $sourceLabel = 'PSA OpenSTAT — Region VI (Western Visayas) Sugarcane (2015–2023)';
            $series = $this->sarimaService->aggregateFromPsaBenchmark(PsaSugarcaneBenchmark::DATASET_REGION_VI);

            $aiContext = $this->buildAiContext($user, true);
        } else {
            $targetMetric = $requestedMetric;
            $frequency = $requestedFrequency;
            $dataSource = ForecastRun::SOURCE_DATABASE;
            $series = $this->sarimaService->aggregateFromDatabase(
                $user,
                $targetMetric,
                $frequency,
                $farmId
            );

            $sourceLabel = $farm
                ? "{$farm->farm_code} — {$farm->name}"
                : ($user->isAdmin() ? 'All Registered Farms' : 'All Assigned Farms');

            $aiContext = $this->buildAiContext($user, false);
        }

        $sarimaResult = $this->sarimaService->runSarima(
            $series,
            $frequency,
            $horizon,
            $targetMetric
        );

        $aiInsights = $this->aiAdvisoryService->generateInsights(
            $sarimaResult,
            $targetMetric,
            $frequency,
            $sourceLabel,
            $aiContext,
            app()->getLocale()
        );

        return ForecastRun::query()->create([
            'user_id' => $user->id,
            'farm_id' => $farmId,
            'target_metric' => $targetMetric,
            'data_source' => $dataSource,
            'source_label' => $sourceLabel,
            'frequency' => $frequency,
            'horizon' => $horizon,
            'model_used' => $sarimaResult['model_used'],
            'is_fallback' => $sarimaResult['is_fallback'],
            'model_notice' => $sarimaResult['notice'],
            'historical_count' => $sarimaResult['historical_count'],
            'historical_series' => $sarimaResult['historical_series'],
            'forecast_series' => $sarimaResult['forecast_series'],
            'metrics' => $sarimaResult['metrics'],
            'ai_provider' => $aiInsights['provider'],
            'ai_model' => $aiInsights['model'],
            'ai_latency_ms' => $aiInsights['latency_ms'],
            'ai_generated_at' => Carbon::now(),
            'ai_summary' => $aiInsights['summary'],
            'ai_recommendations' => $aiInsights['recommendations'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAiContext(User $user, bool $isPsaBenchmark): array
    {
        if ($isPsaBenchmark) {
            return [
                'dataset_type' => 'Official Philippine Statistics Authority (PSA OpenSTAT) regional sugarcane production benchmark',
                'region' => 'Region VI (Western Visayas, Philippines — includes Negros Occidental pre-2024 NIR split)',
                'unit' => 'Metric Tons (MT) of Sugarcane for Centrifugal Sugar',
            ];
        }

        $expenseSummary = $this->metricsService->getExpenseSummary($user);
        $topCategory = collect($expenseSummary['by_category'])
            ->sortByDesc(fn (array $item) => (float) $item['total'])
            ->first();

        return [
            'top_expense_category' => $topCategory['label'] ?? null,
            'total_recorded_expenses_php' => $expenseSummary['total_recorded_expenses'],
        ];
    }

    private function shouldAutoGenerate(User $user, ?ForecastRun $latestRun): bool
    {
        if ($latestRun === null) {
            return true;
        }

        if ($latestRun->data_source !== ForecastRun::SOURCE_DATABASE) {
            return false;
        }

        $latestUpdated = null;

        if ($latestRun->target_metric === ForecastRun::METRIC_HARVEST_MT) {
            $latestUpdated = HarvestRecord::query()
                ->accessibleBy($user)
                ->max('updated_at');
        } else {
            $latestExpense = ProductionExpense::query()
                ->accessibleBy($user)
                ->max('updated_at');
            $latestInput = AgriculturalInput::query()
                ->accessibleBy($user)
                ->max('updated_at');

            $latestUpdated = collect([$latestExpense, $latestInput])->filter()->max();
        }

        if (! $latestUpdated || ! $latestRun->created_at) {
            return false;
        }

        return Carbon::parse($latestUpdated)->gt($latestRun->created_at);
    }

    /**
     * Build a concise, human-readable summary of the exact records that triggered an auto-refresh
     * and how the SARIMA projected total shifted compared to the previous run.
     *
     * @return array{
     *     previous_run_id: int,
     *     previous_total: float,
     *     new_total: float,
     *     delta: float,
     *     delta_pct: float|null,
     *     trigger_type: string,
     *     trigger_count: int,
     *     trigger_items: list<string>,
     *     only_current_period: bool
     * }
     */
    private function buildAutoRefreshSummary(User $user, ForecastRun $previousRun, ForecastRun $newRun): array
    {
        $since = $previousRun->created_at;
        $farmId = $previousRun->farm_id;
        $currentPeriod = $previousRun->frequency === ForecastRun::FREQ_QUARTERLY
            ? Carbon::now()->year.'-Q'.Carbon::now()->quarter
            : Carbon::now()->format('Y-m');

        $triggerItems = [];
        $triggerCount = 0;
        $allInCurrentPeriod = true;

        if ($previousRun->target_metric === ForecastRun::METRIC_HARVEST_MT) {
            $query = HarvestRecord::query()
                ->accessibleBy($user)
                ->with('farmPlot:id,name')
                ->where('updated_at', '>', $since);

            if ($farmId !== null) {
                $query->whereHas('farmPlot', fn ($q) => $q->where('farm_id', $farmId));
            }

            $records = $query->latest('updated_at')->get();
            $triggerCount = $records->count();
            $triggerType = $triggerCount === 1 ? 'Harvest Record' : 'Harvest Records';

            foreach ($records->take(3) as $rec) {
                $dateStr = $rec->harvest_date?->format('M d, Y') ?? 'Unknown date';
                $mt = number_format(((float) $rec->quantity_kg) / 1000, 2);
                $plotName = $rec->farmPlot?->name ? " ({$rec->farmPlot->name})" : '';
                $triggerItems[] = "{$dateStr} · {$mt} MT{$plotName}";
            }

            foreach ($records as $rec) {
                if (! $rec->harvest_date) {
                    continue;
                }
                $recPeriod = $previousRun->frequency === ForecastRun::FREQ_QUARTERLY
                    ? $rec->harvest_date->year.'-Q'.$rec->harvest_date->quarter
                    : $rec->harvest_date->format('Y-m');
                if ($recPeriod !== $currentPeriod) {
                    $allInCurrentPeriod = false;
                    break;
                }
            }
        } else {
            $expenseQuery = ProductionExpense::query()
                ->accessibleBy($user)
                ->directOnly()
                ->with('farmPlot:id,name')
                ->where('updated_at', '>', $since);

            $inputQuery = AgriculturalInput::query()
                ->accessibleBy($user)
                ->with('farmPlot:id,name')
                ->where('updated_at', '>', $since);

            if ($farmId !== null) {
                $expenseQuery->whereHas('farmPlot', fn ($q) => $q->where('farm_id', $farmId));
                $inputQuery->whereHas('farmPlot', fn ($q) => $q->where('farm_id', $farmId));
            }

            $expenses = $expenseQuery->latest('updated_at')->get();
            $inputs = $inputQuery->latest('updated_at')->get();
            $triggerCount = $expenses->count() + $inputs->count();
            $triggerType = $triggerCount === 1 ? 'Expense / Input Record' : 'Expense / Input Records';

            foreach ($expenses->take(3) as $exp) {
                $dateStr = $exp->expense_date?->format('M d, Y') ?? 'Unknown date';
                $amt = number_format((float) $exp->amount, 2);
                $plotName = $exp->farmPlot?->name ? " ({$exp->farmPlot->name})" : '';
                $triggerItems[] = "{$dateStr} · PHP {$amt}{$plotName}";
            }

            foreach ($inputs->take(max(0, 3 - count($triggerItems))) as $inp) {
                $dateStr = $inp->date_used?->format('M d, Y') ?? 'Unknown date';
                $amt = number_format((float) $inp->total_cost, 2);
                $plotName = $inp->farmPlot?->name ? " ({$inp->farmPlot->name})" : '';
                $triggerItems[] = "{$dateStr} · PHP {$amt} [Input]{$plotName}";
            }

            $allDates = $expenses->pluck('expense_date')->merge($inputs->pluck('date_used'))->filter();
            foreach ($allDates as $d) {
                $recPeriod = $previousRun->frequency === ForecastRun::FREQ_QUARTERLY
                    ? $d->year.'-Q'.$d->quarter
                    : $d->format('Y-m');
                if ($recPeriod !== $currentPeriod) {
                    $allInCurrentPeriod = false;
                    break;
                }
            }
        }

        $previousTotal = $previousRun->projectedTotal();
        $newTotal = $newRun->projectedTotal();
        $delta = round($newTotal - $previousTotal, 2);
        $deltaPct = $previousTotal > 0 ? round(($delta / $previousTotal) * 100, 1) : null;

        return [
            'previous_run_id' => $previousRun->id,
            'previous_total' => $previousTotal,
            'new_total' => $newTotal,
            'delta' => $delta,
            'delta_pct' => $deltaPct,
            'trigger_type' => $triggerType,
            'trigger_count' => $triggerCount,
            'trigger_items' => $triggerItems,
            'only_current_period' => $triggerCount > 0 && $allInCurrentPeriod,
        ];
    }
}
