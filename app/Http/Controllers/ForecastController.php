<?php

namespace App\Http\Controllers;

use App\Models\AgriculturalInput;
use App\Models\AuditLog;
use App\Models\CroppingCycle;
use App\Models\Farm;
use App\Models\FarmPlot;
use App\Models\ForecastRun;
use App\Models\ForecastRunMessage;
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
            'chatMessages' => $this->loadChatMessages($user, $activeRun),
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
            'chatMessages' => $this->loadChatMessages($user, $forecastRun),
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

        $aiContext = $this->buildAiContext(
            $user,
            $forecastRun->data_source === ForecastRun::SOURCE_PSA_BENCHMARK,
            $forecastRun->farm_id
        );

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
            'history' => ['nullable', 'array', 'max:6'],
            'history.*.role' => ['required_with:history', 'string', Rule::in(['user', 'assistant'])],
            'history.*.text' => ['required_with:history', 'string', 'max:1000'],
        ]);

        $question = trim($validated['question']);

        $recentSaved = ForecastRunMessage::query()
            ->where('forecast_run_id', $forecastRun->id)
            ->where('user_id', $user->id)
            ->latest('id')
            ->take(3)
            ->get(['question', 'answer'])
            ->reverse()
            ->values();

        $history = [];
        foreach ($recentSaved as $saved) {
            $history[] = ['role' => 'user', 'text' => (string) $saved->question];
            $history[] = ['role' => 'assistant', 'text' => (string) $saved->answer];
        }
        if ($history === []) {
            $history = $validated['history'] ?? [];
        }

        $aiContext = $this->buildAiContext(
            $user,
            $forecastRun->data_source === ForecastRun::SOURCE_PSA_BENCHMARK,
            $forecastRun->farm_id
        );

        $reply = $this->aiAdvisoryService->answerQuestion(
            $forecastRun,
            $question,
            app()->getLocale(),
            $aiContext,
            $history
        );

        $savedMessage = ForecastRunMessage::query()->create([
            'forecast_run_id' => $forecastRun->id,
            'user_id' => $user->id,
            'question' => $question,
            'answer' => $reply['answer'],
            'provider' => $reply['provider'],
            'model' => $reply['model'],
            'latency_ms' => $reply['latency_ms'],
        ]);

        // Cap saved chat history to the latest 20 exchanges per user per forecast run
        $staleIds = ForecastRunMessage::query()
            ->where('forecast_run_id', $forecastRun->id)
            ->where('user_id', $user->id)
            ->latest('id')
            ->skip(20)
            ->take(100)
            ->pluck('id');

        if ($staleIds->isNotEmpty()) {
            ForecastRunMessage::query()->whereIn('id', $staleIds)->delete();
        }

        return response()->json([
            'id' => $savedMessage->id,
            'provider' => $reply['provider'],
            'model' => $reply['model'],
            'latency_ms' => $reply['latency_ms'],
            'generated_at' => Carbon::now()->format('h:i A'),
            'answer' => $reply['answer'],
        ]);
    }

    public function clearAiMessages(Request $request, ForecastRun $forecastRun): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            ForecastRun::query()->accessibleBy($user)->whereKey($forecastRun->id)->exists(),
            403
        );

        ForecastRunMessage::query()
            ->where('forecast_run_id', $forecastRun->id)
            ->where('user_id', $user->id)
            ->delete();

        return response()->json(['cleared' => true]);
    }

    /**
     * @return list<array{id: int, question: string, answer: string, provider: string, model: string|null, latency_ms: int|null}>
     */
    private function loadChatMessages(User $user, ?ForecastRun $run): array
    {
        if ($run === null) {
            return [];
        }

        return ForecastRunMessage::query()
            ->where('forecast_run_id', $run->id)
            ->where('user_id', $user->id)
            ->latest('id')
            ->take(20)
            ->get(['id', 'question', 'answer', 'provider', 'model', 'latency_ms'])
            ->reverse()
            ->values()
            ->map(fn (ForecastRunMessage $msg): array => [
                'id' => $msg->id,
                'question' => $msg->question,
                'answer' => $msg->answer,
                'provider' => $msg->provider,
                'model' => $msg->model,
                'latency_ms' => $msg->latency_ms,
            ])
            ->all();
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

            $aiContext = $this->buildAiContext($user, false, $farmId);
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
    private function buildAiContext(User $user, bool $isPsaBenchmark, ?int $farmId = null): array
    {
        $asOfDate = Carbon::now()->toDateString();

        if ($isPsaBenchmark) {
            return [
                'dataset_type' => 'Official Philippine Statistics Authority (PSA OpenSTAT) regional sugarcane production benchmark',
                'region' => 'Region VI (Western Visayas, Philippines — includes Negros Occidental pre-2024 NIR split)',
                'unit' => 'Metric Tons (MT) of Sugarcane for Centrifugal Sugar',
                'context_as_of' => $asOfDate,
            ];
        }

        $filters = $farmId !== null ? ['farm_id' => $farmId] : [];
        $expenseSummary = $this->metricsService->getExpenseSummary($user, $filters);
        $recent12mExpenseSummary = $this->metricsService->getExpenseSummary(
            $user,
            array_merge($filters, ['date_from' => Carbon::now()->subYear()->toDateString()])
        );
        $totalExpensesFloat = (float) $expenseSummary['total_recorded_expenses'];

        $sortedCategories = collect($expenseSummary['by_category'])
            ->sortByDesc(fn (array $item) => (float) $item['total'])
            ->values();

        $topCategory = $sortedCategories->first();
        $topCategories = $sortedCategories
            ->take(3)
            ->map(fn (array $item): array => [
                'label' => $item['label'],
                'total_php' => round((float) $item['total'], 2),
                'share_pct' => $totalExpensesFloat > 0
                    ? round(((float) $item['total'] / $totalExpensesFloat) * 100, 1)
                    : 0.0,
            ])
            ->all();

        $harvestSummary = $this->metricsService->getHarvestSummary($user, $filters);

        $historicalHarvestByYear = array_map(
            fn (array $row): array => [
                'year' => $row['year'],
                'total_mt' => round((float) $row['total_mt'], 2),
                'count' => (int) $row['count'],
            ],
            array_slice($harvestSummary['historical_by_year'], 0, 5)
        );

        $topPlotsByHarvest = array_map(
            fn (array $row): array => [
                'plot_code' => $row['plot_code'],
                'plot_name' => $row['plot_name'],
                'farm_name' => $row['farm_name'],
                'total_mt' => round((float) $row['total_mt'], 2),
                'count' => (int) $row['count'],
            ],
            array_slice($harvestSummary['by_plot'], 0, 8)
        );

        $activePlotsQuery = FarmPlot::query()
            ->accessibleBy($user)
            ->where('status', FarmPlot::STATUS_ACTIVE)
            ->when($farmId !== null, fn ($q) => $q->where('farm_id', $farmId));

        $activePlotsCount = (clone $activePlotsQuery)->count();
        $activeAreaHectares = round((float) (clone $activePlotsQuery)->sum('area_hectares'), 2);
        $activePlotsDetail = (clone $activePlotsQuery)
            ->with('farm:id,name')
            ->orderBy('plot_code')
            ->take(12)
            ->get(['id', 'farm_id', 'plot_code', 'name', 'area_hectares', 'sugarcane_variety'])
            ->map(fn (FarmPlot $plot): array => [
                'plot_code' => $plot->plot_code,
                'name' => $plot->name,
                'farm_name' => $plot->farm?->name,
                'area_hectares' => round((float) $plot->area_hectares, 2),
                'sugarcane_variety' => $plot->sugarcane_variety,
            ])
            ->all();

        $activeCycles = CroppingCycle::query()
            ->accessibleBy($user)
            ->where('status', CroppingCycle::STATUS_ACTIVE)
            ->when($farmId !== null, fn ($q) => $q->whereHas('farmPlot', fn ($p) => $p->where('farm_id', $farmId)))
            ->with('farmPlot:id,plot_code,name')
            ->orderByDesc('planting_date')
            ->get(['id', 'farm_plot_id', 'cycle_code', 'crop_type', 'planting_date', 'expected_harvest_date']);

        $activeCropMix = $activeCycles
            ->filter(fn (CroppingCycle $c) => filled($c->crop_type))
            ->groupBy(fn (CroppingCycle $c) => CroppingCycle::CROP_TYPES[$c->crop_type] ?? $c->crop_type)
            ->map(fn ($group) => $group->count())
            ->all();

        $activeCroppingCycles = $activeCycles
            ->take(12)
            ->map(fn (CroppingCycle $c): array => [
                'cycle_code' => $c->cycle_code,
                'plot_name' => $c->farmPlot?->name,
                'crop_type' => $c->cropTypeLabel(),
                'planting_date' => $c->planting_date?->format('Y-m-d'),
                'expected_harvest_date' => $c->expected_harvest_date?->format('Y-m-d'),
            ])
            ->all();

        $context = [
            'context_as_of' => $asOfDate,
            'expense_scope_note' => 'total_recorded_expenses_php is all-time cumulative (direct expenses + agricultural inputs, no double-counting) including the current in-progress period; recent_12m_expenses_php covers the last 12 months.',
            'top_expense_category' => $topCategory['label'] ?? null,
            'top_expense_categories' => $topCategories,
            'total_recorded_expenses_php' => $expenseSummary['total_recorded_expenses'],
            'recent_12m_expenses_php' => $recent12mExpenseSummary['total_recorded_expenses'],
            'total_recorded_harvest_mt' => round((float) $harvestSummary['total_metric_tons'], 2),
            'harvest_records_count' => (int) $harvestSummary['record_count'],
            'historical_harvest_by_year' => $historicalHarvestByYear,
            'top_plots_by_harvest' => $topPlotsByHarvest,
            'active_plots_count' => $activePlotsCount,
            'active_area_hectares' => $activeAreaHectares,
            'active_plots_detail' => $activePlotsDetail,
            'active_crop_mix' => $activeCropMix,
            'active_cropping_cycles' => $activeCroppingCycles,
        ];

        if ($farmId === null) {
            $context['farms_in_scope'] = Farm::query()
                ->accessibleBy($user)
                ->orderBy('farm_code')
                ->take(10)
                ->get(['farm_code', 'name', 'total_area_hectares', 'status'])
                ->map(fn (Farm $farm): array => [
                    'farm_code' => $farm->farm_code,
                    'name' => $farm->name,
                    'total_area_hectares' => round((float) $farm->total_area_hectares, 2),
                    'status' => $farm->status,
                ])
                ->all();
        }

        return $context;
    }

    private function shouldAutoGenerate(User $user, ?ForecastRun $latestRun): bool
    {
        if ($latestRun === null) {
            return true;
        }

        if ($latestRun->data_source !== ForecastRun::SOURCE_DATABASE) {
            return false;
        }

        $farmId = $latestRun->farm_id;
        $latestUpdated = null;

        if ($latestRun->target_metric === ForecastRun::METRIC_HARVEST_MT) {
            $latestUpdated = HarvestRecord::query()
                ->accessibleBy($user)
                ->when($farmId !== null, fn ($q) => $q->whereHas('farmPlot', fn ($p) => $p->where('farm_id', $farmId)))
                ->max('updated_at');
        } else {
            $latestExpense = ProductionExpense::query()
                ->accessibleBy($user)
                ->directOnly()
                ->when($farmId !== null, fn ($q) => $q->whereHas('farmPlot', fn ($p) => $p->where('farm_id', $farmId)))
                ->max('updated_at');
            $latestInput = AgriculturalInput::query()
                ->accessibleBy($user)
                ->when($farmId !== null, fn ($q) => $q->whereHas('farmPlot', fn ($p) => $p->where('farm_id', $farmId)))
                ->max('updated_at');

            $latestUpdated = collect([$latestExpense, $latestInput])->filter()->max();
        }

        if ($latestUpdated && $latestRun->created_at && Carbon::parse($latestUpdated)->gt($latestRun->created_at)) {
            return true;
        }

        if ($latestRun->created_at && $this->getDeletedTriggersSince($user, $latestRun) !== []) {
            return true;
        }

        return $this->hasHistoricalSeriesChanged($user, $latestRun);
    }

    /**
     * Detect deleted harvest/expense/input records in Audit Logs affecting a forecast run's scope.
     *
     * @return list<array{label: string, period: string|null}>
     */
    private function getDeletedTriggersSince(User $user, ForecastRun $run): array
    {
        if (! $run->created_at) {
            return [];
        }

        $types = $run->target_metric === ForecastRun::METRIC_HARVEST_MT
            ? [HarvestRecord::class]
            : [ProductionExpense::class, AgriculturalInput::class];

        $logs = AuditLog::query()
            ->where('event', AuditLog::EVENT_DELETED)
            ->whereIn('auditable_type', $types)
            ->where('created_at', '>', $run->created_at)
            ->latest('created_at')
            ->get();

        if ($logs->isEmpty()) {
            return [];
        }

        $accessiblePlotIds = FarmPlot::query()
            ->accessibleBy($user)
            ->when($run->farm_id !== null, fn ($q) => $q->where('farm_id', $run->farm_id))
            ->pluck('name', 'id');

        $deleted = [];

        foreach ($logs as $log) {
            $old = is_array($log->old_values) ? $log->old_values : [];
            $plotId = isset($old['farm_plot_id']) ? (int) $old['farm_plot_id'] : 0;

            if ($plotId <= 0 || ! $accessiblePlotIds->has($plotId)) {
                continue;
            }

            // Linked production expenses are excluded from SARIMA totals, so deleting them does not affect forecasts.
            if ($log->auditable_type === ProductionExpense::class && ! empty($old['agricultural_input_id'])) {
                continue;
            }

            $plotName = $accessiblePlotIds->get($plotId);
            $plotSuffix = $plotName ? " ({$plotName})" : '';

            $rawDate = match ($log->auditable_type) {
                HarvestRecord::class => $old['harvest_date'] ?? null,
                ProductionExpense::class => $old['expense_date'] ?? null,
                AgriculturalInput::class => $old['date_used'] ?? null,
                default => null,
            };

            $parsedDate = null;
            if ($rawDate) {
                try {
                    $parsedDate = Carbon::parse((string) $rawDate);
                } catch (\Throwable) {
                    $parsedDate = null;
                }
            }

            $dateStr = $parsedDate?->format('M d, Y') ?? 'Unknown date';
            $period = $parsedDate
                ? ($run->frequency === ForecastRun::FREQ_QUARTERLY
                    ? $parsedDate->year.'-Q'.$parsedDate->quarter
                    : $parsedDate->format('Y-m'))
                : null;

            if ($log->auditable_type === HarvestRecord::class) {
                $mt = number_format(((float) ($old['quantity_kg'] ?? 0)) / 1000, 2);
                $label = "[Deleted] {$dateStr} · {$mt} MT{$plotSuffix}";
            } elseif ($log->auditable_type === AgriculturalInput::class) {
                $amt = number_format((float) ($old['total_cost'] ?? 0), 2);
                $label = "[Deleted] {$dateStr} · PHP {$amt} [Input]{$plotSuffix}";
            } else {
                $amt = number_format((float) ($old['amount'] ?? 0), 2);
                $label = "[Deleted] {$dateStr} · PHP {$amt}{$plotSuffix}";
            }

            $deleted[] = [
                'label' => $label,
                'period' => $period,
            ];
        }

        return $deleted;
    }

    /**
     * Secondary safeguard: detect if the underlying historical database series changed (e.g., silent deletion).
     */
    private function hasHistoricalSeriesChanged(User $user, ForecastRun $latestRun): bool
    {
        $currentSeries = $this->sarimaService->aggregateFromDatabase(
            $user,
            $latestRun->target_metric,
            $latestRun->frequency,
            $latestRun->farm_id
        );

        $normalize = static function (array $series): array {
            $map = [];
            foreach ($series as $point) {
                $period = (string) ($point['period'] ?? '');
                $value = round((float) ($point['value'] ?? 0), 2);
                if ($period !== '' && $value > 0.0) {
                    $map[$period] = $value;
                }
            }
            ksort($map);

            return $map;
        };

        $storedSeries = $latestRun->historical_series ?? [];
        $currentLastPeriod = $currentSeries !== [] ? (string) ($currentSeries[array_key_last($currentSeries)]['period'] ?? '') : '';
        $storedLastPeriod = $storedSeries !== [] ? (string) ($storedSeries[array_key_last($storedSeries)]['period'] ?? '') : '';

        if ($currentLastPeriod !== '' && $storedLastPeriod !== '' && $currentLastPeriod !== $storedLastPeriod) {
            return true;
        }

        $currentMap = $normalize($currentSeries);
        $storedMap = $normalize($storedSeries);

        if (array_keys($currentMap) !== array_keys($storedMap)) {
            return true;
        }

        foreach ($currentMap as $period => $value) {
            if (abs($value - $storedMap[$period]) > 0.02) {
                return true;
            }
        }

        return false;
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
     *     trigger_action: string,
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
        $updatedCount = 0;
        $allInCurrentPeriod = true;

        $deletedTriggers = $this->getDeletedTriggersSince($user, $previousRun);
        $deletedCount = count($deletedTriggers);

        if ($previousRun->target_metric === ForecastRun::METRIC_HARVEST_MT) {
            $query = HarvestRecord::query()
                ->accessibleBy($user)
                ->with('farmPlot:id,name')
                ->where('updated_at', '>', $since);

            if ($farmId !== null) {
                $query->whereHas('farmPlot', fn ($q) => $q->where('farm_id', $farmId));
            }

            $records = $query->latest('updated_at')->get();
            $updatedCount = $records->count();
            $triggerCount = $updatedCount + $deletedCount;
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
            $updatedCount = $expenses->count() + $inputs->count();
            $triggerCount = $updatedCount + $deletedCount;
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

        foreach (array_slice($deletedTriggers, 0, max(0, 3 - count($triggerItems))) as $del) {
            $triggerItems[] = $del['label'];
        }

        foreach ($deletedTriggers as $del) {
            if ($del['period'] !== null && $del['period'] !== $currentPeriod) {
                $allInCurrentPeriod = false;
                break;
            }
        }

        $triggerAction = match (true) {
            $updatedCount > 0 && $deletedCount > 0 => 'updated/deleted',
            $deletedCount > 0 => 'deleted',
            default => 'updated',
        };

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
            'trigger_action' => $triggerAction,
            'trigger_type' => $triggerType,
            'trigger_count' => $triggerCount,
            'trigger_items' => $triggerItems,
            'only_current_period' => $triggerCount > 0 && $allInCurrentPeriod,
        ];
    }
}
