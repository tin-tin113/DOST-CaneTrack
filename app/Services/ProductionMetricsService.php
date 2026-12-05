<?php

namespace App\Services;

use App\Models\AgriculturalInput;
use App\Models\CroppingCycle;
use App\Models\CultivationActivity;
use App\Models\Farm;
use App\Models\Farmer;
use App\Models\FarmPlot;
use App\Models\HarvestRecord;
use App\Models\ProductionExpense;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ProductionMetricsService
{
    /**
     * Compute non-duplicated production expense summary for a user with optional filters.
     *
     * Total Recorded Production Expenses = Direct Production Expenses (unlinked) + Agricultural Input Costs.
     * Any ProductionExpense row linked to an AgriculturalInput record is excluded from the combined sum
     * to guarantee zero double-counting.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     direct_expenses: string,
     *     agricultural_input_costs: string,
     *     linked_expense_records_total: string,
     *     total_recorded_expenses: string,
     *     by_category: list<array{key: string, label: string, source: string, total: string}>
     * }
     */
    public function getExpenseSummary(User $user, array $filters = []): array
    {
        $directQuery = $this->applyRecordFilters(
            ProductionExpense::query()->accessibleBy($user)->directOnly(),
            $filters,
            'expense_date'
        );

        $linkedQuery = $this->applyRecordFilters(
            ProductionExpense::query()->accessibleBy($user)->whereNotNull('agricultural_input_id'),
            $filters,
            'expense_date'
        );

        $inputQuery = $this->applyRecordFilters(
            AgriculturalInput::query()->accessibleBy($user),
            $filters,
            'date_used'
        );

        if (! empty($filters['category'])) {
            $directQuery->where('category', $filters['category']);
            $linkedQuery->where('category', $filters['category']);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $directQuery->where(function (Builder $sub) use ($search): void {
                $sub->where('description', 'like', "%{$search}%")
                    ->orWhere('remarks', 'like', "%{$search}%");
            });
            $linkedQuery->where(function (Builder $sub) use ($search): void {
                $sub->where('description', 'like', "%{$search}%")
                    ->orWhere('remarks', 'like', "%{$search}%");
            });
            $inputQuery->where(function (Builder $sub) use ($search): void {
                $sub->where('input_name', 'like', "%{$search}%")
                    ->orWhere('remarks', 'like', "%{$search}%");
            });
        }

        $directTotal = $this->sumDecimal((clone $directQuery)->pluck('amount'), 2);
        $linkedTotal = $this->sumDecimal((clone $linkedQuery)->pluck('amount'), 2);

        // Include agricultural input costs unless filtered strictly to a non-input direct expense category
        $inputTotal = '0.00';
        $inputRows = collect();
        if (empty($filters['category'])) {
            $inputRows = (clone $inputQuery)->get(['input_category', 'total_cost']);
            $inputTotal = $this->sumDecimal($inputRows->pluck('total_cost'), 2);
        }

        $combinedTotal = bcadd($directTotal, $inputTotal, 2);

        $byCategory = [];
        $expenseLabels = ProductionExpense::localizedCategories();
        $inputLabels = AgriculturalInput::localizedCategories();
        $inputPrefix = __('canetrack.dashboard.input_cost_prefix');
        if ($inputPrefix === 'canetrack.dashboard.input_cost_prefix') {
            $inputPrefix = 'Input:';
        }

        $directByCat = (clone $directQuery)
            ->get(['category', 'amount'])
            ->groupBy('category');

        foreach ($directByCat as $category => $items) {
            $catTotal = $this->sumDecimal($items->pluck('amount'), 2);
            if (bccomp($catTotal, '0.00', 2) > 0) {
                $byCategory[] = [
                    'key' => 'expense_'.$category,
                    'label' => $expenseLabels[$category] ?? ucfirst((string) $category),
                    'source' => 'Direct Expense',
                    'total' => $catTotal,
                ];
            }
        }

        if ($inputRows->isNotEmpty()) {
            foreach ($inputRows->groupBy('input_category') as $inputCategory => $items) {
                $catTotal = $this->sumDecimal($items->pluck('total_cost'), 2);
                if (bccomp($catTotal, '0.00', 2) > 0) {
                    $label = $inputLabels[$inputCategory] ?? ucfirst((string) $inputCategory);
                    $byCategory[] = [
                        'key' => 'input_'.$inputCategory,
                        'label' => $inputPrefix.' '.$label,
                        'source' => 'Agricultural Input',
                        'total' => $catTotal,
                    ];
                }
            }
        }

        usort($byCategory, fn (array $a, array $b): int => bccomp($b['total'], $a['total'], 2));

        return [
            'direct_expenses' => $directTotal,
            'agricultural_input_costs' => $inputTotal,
            'linked_expense_records_total' => $linkedTotal,
            'total_recorded_expenses' => $combinedTotal,
            'by_category' => $byCategory,
        ];
    }

    /**
     * Compute harvest summaries (overall, per plot, per cycle, and historical by year) in canonical kg & MT.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     total_kg: string,
     *     total_metric_tons: string,
     *     record_count: int,
     *     by_plot: list<array{plot_id: int, plot_code: string, plot_name: string, farm_name: string, total_kg: string, total_mt: string, count: int}>,
     *     by_cycle: list<array{cycle_id: int, cycle_code: string, cycle_name: string, plot_name: string, status: string, total_kg: string, total_mt: string, count: int}>,
     *     historical_by_year: list<array{year: string, total_kg: string, total_mt: string, count: int}>
     * }
     */
    public function getHarvestSummary(User $user, array $filters = []): array
    {
        $query = $this->applyRecordFilters(
            HarvestRecord::query()
                ->accessibleBy($user)
                ->with(['farmPlot.farm', 'croppingCycle']),
            $filters,
            'harvest_date'
        );

        if (! empty($filters['unit'])) {
            $query->where('unit', (string) $filters['unit']);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $sub) use ($search): void {
                $sub->where('remarks', 'like', "%{$search}%")
                    ->orWhereHas('farmPlot', fn (Builder $p) => $p->where('name', 'like', "%{$search}%")->orWhere('plot_code', 'like', "%{$search}%"))
                    ->orWhereHas('croppingCycle', fn (Builder $c) => $c->where('cycle_name', 'like', "%{$search}%")->orWhere('cycle_code', 'like', "%{$search}%"));
            });
        }

        $records = $query->get();

        $totalKg = $this->sumDecimal($records->pluck('quantity_kg'), 3);

        $byPlot = $records
            ->groupBy('farm_plot_id')
            ->map(function (Collection $group): array {
                /** @var HarvestRecord $first */
                $first = $group->first();
                $plotKg = $this->sumDecimal($group->pluck('quantity_kg'), 3);

                return [
                    'plot_id' => $first->farm_plot_id,
                    'plot_code' => $first->farmPlot?->plot_code ?? 'N/A',
                    'plot_name' => $first->farmPlot?->name ?? 'Unknown Plot',
                    'farm_name' => $first->farmPlot?->farm?->name ?? 'Unknown Farm',
                    'total_kg' => $plotKg,
                    'total_mt' => HarvestRecord::kilogramsToMetricTons($plotKg),
                    'count' => $group->count(),
                ];
            })
            ->sort(fn (array $a, array $b): int => bccomp($b['total_kg'], $a['total_kg'], 3))
            ->values()
            ->all();

        $byCycle = $records
            ->groupBy('cropping_cycle_id')
            ->map(function (Collection $group): array {
                /** @var HarvestRecord $first */
                $first = $group->first();
                $cycleKg = $this->sumDecimal($group->pluck('quantity_kg'), 3);

                return [
                    'cycle_id' => $first->cropping_cycle_id,
                    'cycle_code' => $first->croppingCycle?->cycle_code ?? 'N/A',
                    'cycle_name' => $first->croppingCycle?->cycle_name ?? 'Unknown Cycle',
                    'plot_name' => $first->farmPlot?->name ?? 'Unknown Plot',
                    'status' => $first->croppingCycle?->statusLabel() ?? 'Unknown',
                    'total_kg' => $cycleKg,
                    'total_mt' => HarvestRecord::kilogramsToMetricTons($cycleKg),
                    'count' => $group->count(),
                ];
            })
            ->sort(fn (array $a, array $b): int => bccomp($b['total_kg'], $a['total_kg'], 3))
            ->values()
            ->all();

        $historicalByYear = $records
            ->groupBy(fn (HarvestRecord $r): string => $r->harvest_date->format('Y'))
            ->map(function (Collection $group, string $year): array {
                $yearKg = $this->sumDecimal($group->pluck('quantity_kg'), 3);

                return [
                    'year' => $year,
                    'total_kg' => $yearKg,
                    'total_mt' => HarvestRecord::kilogramsToMetricTons($yearKg),
                    'count' => $group->count(),
                ];
            })
            ->sortByDesc('year')
            ->values()
            ->all();

        return [
            'total_kg' => $totalKg,
            'total_metric_tons' => HarvestRecord::kilogramsToMetricTons($totalKg),
            'record_count' => $records->count(),
            'by_plot' => $byPlot,
            'by_cycle' => $byCycle,
            'historical_by_year' => $historicalByYear,
        ];
    }

    /**
     * Gather complete dynamic dashboard metrics, recent records, and Chart.js datasets.
     *
     * @return array<string, mixed>
     */
    public function getDashboardData(User $user): array
    {
        $totalFarmers = Farmer::query()->accessibleBy($user)->count();
        $totalFarms = Farm::query()->accessibleBy($user)->count();
        $totalPlots = FarmPlot::query()->accessibleBy($user)->count();
        $activeCycles = CroppingCycle::query()
            ->accessibleBy($user)
            ->where('status', CroppingCycle::STATUS_ACTIVE)
            ->count();

        $totalInputsCount = AgriculturalInput::query()->accessibleBy($user)->count();
        $expenseSummary = $this->getExpenseSummary($user);
        $harvestSummary = $this->getHarvestSummary($user);

        $recentActivities = CultivationActivity::query()
            ->accessibleBy($user)
            ->with(['farmPlot.farm', 'croppingCycle'])
            ->orderByDesc('activity_date')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $recentHarvests = HarvestRecord::query()
            ->accessibleBy($user)
            ->with(['farmPlot.farm', 'croppingCycle'])
            ->orderByDesc('harvest_date')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return [
            'kpis' => [
                'total_farmers' => $totalFarmers,
                'total_farms' => $totalFarms,
                'total_plots' => $totalPlots,
                'active_cycles' => $activeCycles,
                'total_inputs_count' => $totalInputsCount,
                'total_input_costs' => $expenseSummary['agricultural_input_costs'],
                'direct_expenses' => $expenseSummary['direct_expenses'],
                'total_expenses' => $expenseSummary['total_recorded_expenses'],
                'total_harvest_kg' => $harvestSummary['total_kg'],
                'total_harvest_mt' => $harvestSummary['total_metric_tons'],
                'harvest_records_count' => $harvestSummary['record_count'],
            ],
            'recent_activities' => $recentActivities,
            'recent_harvests' => $recentHarvests,
            'charts' => [
                'harvest_by_cycle' => [
                    'labels' => array_map(
                        fn (array $item): string => $item['cycle_code'].' - '.$item['plot_name'],
                        array_slice($harvestSummary['by_cycle'], 0, 10)
                    ),
                    'values_kg' => array_map(
                        fn (array $item): float => (float) $item['total_kg'],
                        array_slice($harvestSummary['by_cycle'], 0, 10)
                    ),
                    'values_mt' => array_map(
                        fn (array $item): float => (float) $item['total_mt'],
                        array_slice($harvestSummary['by_cycle'], 0, 10)
                    ),
                ],
                'expenses_by_category' => [
                    'labels' => array_map(
                        fn (array $item): string => $item['label'],
                        $expenseSummary['by_category']
                    ),
                    'values' => array_map(
                        fn (array $item): float => (float) $item['total'],
                        $expenseSummary['by_category']
                    ),
                ],
                'harvest_by_plot' => [
                    'labels' => array_map(
                        fn (array $item): string => $item['plot_code'].' ('.$item['plot_name'].')',
                        array_slice($harvestSummary['by_plot'], 0, 10)
                    ),
                    'values_kg' => array_map(
                        fn (array $item): float => (float) $item['total_kg'],
                        array_slice($harvestSummary['by_plot'], 0, 10)
                    ),
                    'values_mt' => array_map(
                        fn (array $item): float => (float) $item['total_mt'],
                        array_slice($harvestSummary['by_plot'], 0, 10)
                    ),
                ],
            ],
        ];
    }

    /**
     * Apply shared filters (farmer, farm, plot, cycle, date range) to any plot/cycle-linked query.
     *
     * @param  array<string, mixed>  $filters
     */
    public function applyRecordFilters(Builder $query, array $filters, string $dateColumn): Builder
    {
        if (! empty($filters['farmer_id'])) {
            $farmerId = (int) $filters['farmer_id'];
            $query->whereHas('farmPlot.farm', fn (Builder $sub) => $sub->where('farmer_id', $farmerId));
        }

        if (! empty($filters['farm_id'])) {
            $farmId = (int) $filters['farm_id'];
            $query->whereHas('farmPlot', fn (Builder $sub) => $sub->where('farm_id', $farmId));
        }

        if (! empty($filters['farm_plot_id'])) {
            $query->where('farm_plot_id', (int) $filters['farm_plot_id']);
        }

        if (! empty($filters['cropping_cycle_id'])) {
            $query->where('cropping_cycle_id', (int) $filters['cropping_cycle_id']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate($dateColumn, '>=', (string) $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate($dateColumn, '<=', (string) $filters['date_to']);
        }

        return $query;
    }

    /**
     * Sum decimal strings accurately with BCMath.
     *
     * @param  Collection<int, mixed>  $values
     */
    private function sumDecimal(Collection $values, int $scale): string
    {
        $sum = number_format(0, $scale, '.', '');

        foreach ($values as $value) {
            $normalized = number_format((float) $value, $scale, '.', '');
            $sum = bcadd($sum, $normalized, $scale);
        }

        return $sum;
    }
}
