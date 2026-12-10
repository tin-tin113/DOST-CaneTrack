<?php

namespace App\Services;

use App\Models\AgriculturalInput;
use App\Models\ForecastRun;
use App\Models\HarvestRecord;
use App\Models\ProductionExpense;
use App\Models\PsaSugarcaneBenchmark;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Process;
use RuntimeException;

class SarimaForecastService
{
    /**
     * Aggregate historical time-series data from CaneTrack's database for a user and optional farm.
     *
     * @return list<array{period: string, value: float}>
     */
    public function aggregateFromDatabase(
        User $user,
        string $metric,
        string $frequency = ForecastRun::FREQ_MONTHLY,
        ?int $farmId = null,
    ): array {
        $buckets = [];
        $todayEnd = Carbon::now()->endOfDay();

        if ($metric === ForecastRun::METRIC_HARVEST_MT) {
            $query = HarvestRecord::query()
                ->accessibleBy($user)
                ->select(['harvest_date', 'quantity_kg']);

            if ($farmId !== null) {
                $query->whereHas('farmPlot', fn ($q) => $q->where('farm_id', $farmId));
            }

            foreach ($query->orderBy('harvest_date')->get() as $record) {
                if (! $record->harvest_date || $record->harvest_date->gt($todayEnd)) {
                    continue;
                }
                $period = $this->formatDateToPeriod($record->harvest_date, $frequency);
                $mt = ((float) $record->quantity_kg) / 1000.0;
                $buckets[$period] = ($buckets[$period] ?? 0.0) + $mt;
            }
        } else {
            // Non-duplicated expenses: direct production expenses + agricultural input costs
            $directQuery = ProductionExpense::query()
                ->accessibleBy($user)
                ->directOnly()
                ->select(['expense_date', 'amount']);

            $inputQuery = AgriculturalInput::query()
                ->accessibleBy($user)
                ->select(['date_used', 'total_cost']);

            if ($farmId !== null) {
                $directQuery->whereHas('farmPlot', fn ($q) => $q->where('farm_id', $farmId));
                $inputQuery->whereHas('farmPlot', fn ($q) => $q->where('farm_id', $farmId));
            }

            foreach ($directQuery->orderBy('expense_date')->get() as $expense) {
                if (! $expense->expense_date || $expense->expense_date->gt($todayEnd)) {
                    continue;
                }
                $period = $this->formatDateToPeriod($expense->expense_date, $frequency);
                $buckets[$period] = ($buckets[$period] ?? 0.0) + (float) $expense->amount;
            }

            foreach ($inputQuery->orderBy('date_used')->get() as $input) {
                if (! $input->date_used || $input->date_used->gt($todayEnd)) {
                    continue;
                }
                $period = $this->formatDateToPeriod($input->date_used, $frequency);
                $buckets[$period] = ($buckets[$period] ?? 0.0) + (float) $input->total_cost;
            }
        }

        ksort($buckets);

        // Exclude the still-in-progress current month/quarter when enough completed periods exist,
        // so partial-period entries don't create an artificial end-of-series drop during backtesting.
        $now = Carbon::now();
        $currentPeriod = $this->formatDateToPeriod($now, $frequency);
        if (isset($buckets[$currentPeriod]) && count($buckets) > 3) {
            unset($buckets[$currentPeriod]);
        }

        // Anchor the series to the most recently completed period when enough real history exists,
        // so trailing off-season zero months are accounted for and forecasts project future periods.
        if (count($buckets) >= 3) {
            $lastCompletedDate = $frequency === ForecastRun::FREQ_QUARTERLY
                ? $now->copy()->firstOfQuarter()->subQuarter()
                : $now->copy()->startOfMonth()->subMonth();
            $lastCompletedPeriod = $this->formatDateToPeriod($lastCompletedDate, $frequency);
            $lastRecordedPeriod = (string) array_key_last($buckets);

            if (strcmp($lastRecordedPeriod, $lastCompletedPeriod) < 0) {
                $buckets[$lastCompletedPeriod] = 0.0;
                ksort($buckets);
            }
        }

        $series = [];
        foreach ($buckets as $period => $value) {
            $series[] = [
                'period' => $period,
                'value' => round($value, 3),
            ];
        }

        return $series;
    }

    /**
     * Load official PSA OpenSTAT quarterly sugarcane production series from the database.
     *
     * @return list<array{period: string, value: float}>
     */
    public function aggregateFromPsaBenchmark(string $datasetCode = PsaSugarcaneBenchmark::DATASET_REGION_VI): array
    {
        return PsaSugarcaneBenchmark::query()
            ->where('dataset_code', $datasetCode)
            ->orderBy('year')
            ->orderBy('quarter')
            ->get(['period', 'volume_mt'])
            ->map(fn (PsaSugarcaneBenchmark $row): array => [
                'period' => $row->period,
                'value' => round((float) $row->volume_mt, 2),
            ])
            ->values()
            ->all();
    }

    /**
     * Execute the Python SARIMA forecasting script and return the parsed JSON output.
     *
     * @param  list<array{period: string, value: float}>  $series
     * @return array{
     *     ok: bool,
     *     model_used: string,
     *     is_fallback: bool,
     *     notice: string|null,
     *     historical_count: int,
     *     historical_series: list<array{period: string, value: float}>,
     *     forecast_series: list<array{period: string, forecast: float, lower: float, upper: float}>,
     *     metrics: array{mae: float, rmse: float, mape: float|null, aic: float|null, test_periods: int, accuracy_rating: string}
     * }
     */
    public function runSarima(
        array $series,
        string $frequency = ForecastRun::FREQ_MONTHLY,
        int $horizon = 6,
        string $metric = ForecastRun::METRIC_HARVEST_MT,
    ): array {
        if (count($series) < 3) {
            throw new RuntimeException(
                "At least 3 historical {$frequency} periods are required to generate a forecast (found ".count($series).').'
            );
        }

        $scriptPath = base_path('scripts'.DIRECTORY_SEPARATOR.'sarima_forecast.py');
        if (! is_file($scriptPath)) {
            throw new RuntimeException('SARIMA forecasting script is missing at scripts/sarima_forecast.py.');
        }

        $pythonBin = (string) config('services.sarima.python_bin', 'python');
        $timeout = (int) config('services.sarima.timeout', 45);

        $payload = json_encode([
            'series' => $series,
            'frequency' => $frequency,
            'horizon' => $horizon,
            'metric' => $metric,
        ], JSON_THROW_ON_ERROR);

        $result = Process::timeout($timeout)
            ->input($payload)
            ->run([$pythonBin, $scriptPath]);

        $output = trim($result->output());
        $decoded = $output !== '' ? json_decode($output, true) : null;

        if (! is_array($decoded)) {
            $errDetail = trim($result->errorOutput()) ?: 'Invalid response from Python SARIMA script.';
            throw new RuntimeException('SARIMA execution failed: '.$errDetail);
        }

        if (empty($decoded['ok'])) {
            throw new RuntimeException((string) ($decoded['error'] ?? 'SARIMA model could not generate a forecast.'));
        }

        /** @var array{ok: bool, model_used: string, is_fallback: bool, notice: string|null, historical_count: int, historical_series: list<array{period: string, value: float}>, forecast_series: list<array{period: string, forecast: float, lower: float, upper: float}>, metrics: array{mae: float, rmse: float, mape: float|null, aic: float|null, test_periods: int, accuracy_rating: string}} $decoded */
        return $decoded;
    }

    private function formatDateToPeriod(Carbon $date, string $frequency): string
    {
        if ($frequency === ForecastRun::FREQ_QUARTERLY) {
            return $date->year.'-Q'.$date->quarter;
        }

        return $date->format('Y-m');
    }
}
