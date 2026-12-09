<?php

namespace Database\Seeders;

use App\Models\CroppingCycle;
use App\Models\Farm;
use App\Models\HarvestRecord;
use App\Models\ProductionExpense;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds continuous monthly (2023-01 to 2026-11) seasonal sugarcane harvest and
 * production expense benchmark data per farm (modeled on Negros Occidental milling cycles)
 * so full seasonal SARIMA (s = 12) works cleanly for both Administrators and Farm Recordkeepers
 * without artificial empty-month gaps.
 *
 * Idempotent per farm & month: skips any month that already has a recorded harvest/expense.
 */
class HistoricalForecastSeeder extends Seeder
{
    public const MARKER = '[SARIMA Historical Benchmark]';

    public function run(): void
    {
        $farms = Farm::query()
            ->with(['plots' => fn ($q) => $q->orderBy('id')])
            ->orderBy('id')
            ->get();

        $recorder = User::query()->where('role', User::ROLE_RECORDKEEPER)->first()
            ?? User::query()->first();

        if ($farms->isEmpty() || ! $recorder) {
            return;
        }

        // Seasonal multipliers reflecting Negros Occidental sugarcane milling calendar:
        // Peak harvest: Nov - Apr (dry/milling season); low off-season: Jun - Sep (rainy/cultivation)
        $harvestSeasonalIndex = [
            1 => 1.38,  // Jan (Peak Milling)
            2 => 1.52,  // Feb (Peak Milling)
            3 => 1.60,  // Mar (Peak Milling)
            4 => 1.28,  // Apr (Late Milling)
            5 => 0.85,  // May (Tail-end Milling)
            6 => 0.42,  // Jun (Off-season)
            7 => 0.35,  // Jul (Off-season)
            8 => 0.45,  // Aug (Early Harvest)
            9 => 0.62,  // Sep (Milling Opening)
            10 => 0.92, // Oct (Ramp-up)
            11 => 1.18, // Nov (Active Milling)
            12 => 1.32, // Dec (Active Milling)
        ];

        $expenseSeasonalIndex = [
            1 => 1.25,
            2 => 1.30,
            3 => 1.35,
            4 => 1.05,
            5 => 1.15,
            6 => 1.22,
            7 => 1.18,
            8 => 0.95,
            9 => 0.88,
            10 => 0.92,
            11 => 1.08,
            12 => 1.18,
        ];

        $noisePattern = [-0.04, 0.03, -0.02, 0.05, -0.03, 0.02, -0.01, 0.04, -0.03, 0.02, -0.02, 0.03];

        DB::transaction(function () use ($farms, $recorder, $harvestSeasonalIndex, $expenseSeasonalIndex, $noisePattern): void {
            foreach ($farms as $farmIdx => $farm) {
                $primaryPlot = $farm->plots->first();
                if (! $primaryPlot) {
                    continue;
                }

                $farmScale = 0.85 + (($farmIdx % 4) * 0.15);
                $baseMonthlyMt = 55.0 * $farmScale;
                $baseMonthlyExpense = 24000.0 * $farmScale;

                $cyclesByYear = [];
                foreach ([2023, 2024, 2025, 2026] as $idx => $year) {
                    $code = "CY-HIST-F{$farm->id}-{$year}";
                    $cyclesByYear[$year] = CroppingCycle::query()->firstOrCreate(
                        ['cycle_code' => $code],
                        [
                            'farm_plot_id' => $primaryPlot->id,
                            'cycle_name' => "{$farm->name} Historical Season {$year}",
                            'crop_type' => $idx === 0 ? 'Plant Cane' : ($idx >= 3 ? 'Ratoon 3+' : "Ratoon {$idx}"),
                            'planting_date' => "{$year}-01-05",
                            'expected_harvest_date' => "{$year}-12-20",
                            'actual_harvest_date' => $year < 2026 ? "{$year}-12-20" : null,
                            'status' => $year < 2026 ? CroppingCycle::STATUS_CLOSED : CroppingCycle::STATUS_ACTIVE,
                            'notes' => self::MARKER.' Multi-year benchmark cycle for SARIMA time-series evaluation.',
                        ]
                    );
                }

                $existingHarvestMonths = HarvestRecord::query()
                    ->whereHas('farmPlot', fn ($q) => $q->where('farm_id', $farm->id))
                    ->pluck('harvest_date')
                    ->map(fn ($d) => Carbon::parse($d)->format('Y-m'))
                    ->flip()
                    ->all();

                $existingExpenseMonths = ProductionExpense::query()
                    ->whereHas('farmPlot', fn ($q) => $q->where('farm_id', $farm->id))
                    ->pluck('expense_date')
                    ->map(fn ($d) => Carbon::parse($d)->format('Y-m'))
                    ->flip()
                    ->all();

                $monthIndex = 0;
                foreach ([2023, 2024, 2025, 2026] as $year) {
                    $cycle = $cyclesByYear[$year];
                    $yearGrowthFactor = 1.0 + (($year - 2023) * 0.045);
                    $maxMonth = $year === 2026 ? 11 : 12;

                    for ($month = 1; $month <= $maxMonth; $month++) {
                        $date = Carbon::create($year, $month, 15);
                        $ym = $date->format('Y-m');
                        $noise = $noisePattern[($monthIndex + $year + $farmIdx) % count($noisePattern)];
                        $plot = $farm->plots[$monthIndex % $farm->plots->count()];

                        if (! isset($existingHarvestMonths[$ym])) {
                            $harvestMt = round(
                                $baseMonthlyMt * $yearGrowthFactor * $harvestSeasonalIndex[$month] * (1.0 + $noise),
                                3
                            );

                            HarvestRecord::query()->create([
                                'farm_plot_id' => $plot->id,
                                'cropping_cycle_id' => $cycle->id,
                                'recorded_by' => $recorder->id,
                                'harvest_date' => $date->toDateString(),
                                'quantity' => $harvestMt,
                                'unit' => HarvestRecord::UNIT_TONS,
                                'remarks' => self::MARKER." Monthly benchmark harvest ({$date->format('M Y')})",
                            ]);
                        }

                        if (! isset($existingExpenseMonths[$ym])) {
                            $expenseAmount = round(
                                $baseMonthlyExpense * $yearGrowthFactor * $expenseSeasonalIndex[$month] * (1.0 - ($noise * 0.7)),
                                2
                            );

                            $category = in_array($month, [1, 2, 3, 11, 12], true)
                                ? ProductionExpense::CATEGORY_TRANSPORTATION
                                : (in_array($month, [5, 6, 7], true)
                                    ? ProductionExpense::CATEGORY_LAND_PREPARATION
                                    : ProductionExpense::CATEGORY_LABOR);

                            ProductionExpense::query()->create([
                                'farm_plot_id' => $plot->id,
                                'cropping_cycle_id' => $cycle->id,
                                'agricultural_input_id' => null,
                                'recorded_by' => $recorder->id,
                                'category' => $category,
                                'description' => "Monthly sugarcane operations ({$date->format('M Y')})",
                                'amount' => $expenseAmount,
                                'expense_date' => $date->copy()->subDays(3)->toDateString(),
                                'remarks' => self::MARKER." Monthly benchmark expense ({$date->format('M Y')})",
                            ]);
                        }

                        $monthIndex++;
                    }
                }
            }
        });
    }
}
