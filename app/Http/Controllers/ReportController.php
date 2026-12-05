<?php

namespace App\Http\Controllers;

use App\Models\AgriculturalInput;
use App\Models\CroppingCycle;
use App\Models\CultivationActivity;
use App\Models\Farmer;
use App\Models\FarmPlot;
use App\Models\HarvestRecord;
use App\Models\ProductionExpense;
use App\Models\User;
use App\Services\CsvExportService;
use App\Services\ProductionMetricsService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * @var array<string, string>
     */
    public const REPORT_TYPES = [
        'summary' => 'Recorded Production Summary',
        'farmers' => 'Farmer Records',
        'plots' => 'Farm Plots',
        'cycles' => 'Cropping Cycles',
        'activities' => 'Cultivation Activities',
        'inputs' => 'Agricultural Input Usage',
        'expenses' => 'Production Expenses',
        'harvests' => 'Harvest History',
    ];

    public function __construct(
        public ProductionMetricsService $metrics,
        public CsvExportService $csvExport,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $type = (string) $request->query('type', 'summary');

        if (! array_key_exists($type, self::REPORT_TYPES)) {
            $type = 'summary';
        }

        $filters = $this->extractFilters($request);
        $reportData = $this->buildReportData($user, $type, $filters);

        return view('reports.index', [
            'type' => $type,
            'reportTypes' => self::REPORT_TYPES,
            'filters' => $filters,
            'reportData' => $reportData,
            'farmers' => Farmer::query()->accessibleBy($user)->orderBy('full_name')->get(),
            'plots' => FarmPlot::query()->accessibleBy($user)->with('farm')->orderBy('plot_code')->get(),
            'cycles' => CroppingCycle::query()->accessibleBy($user)->with('farmPlot')->orderByDesc('planting_date')->get(),
        ]);
    }

    public function print(Request $request): View
    {
        $user = $request->user();
        $type = (string) $request->query('type', 'summary');

        if (! array_key_exists($type, self::REPORT_TYPES)) {
            $type = 'summary';
        }

        $filters = $this->extractFilters($request);
        $reportData = $this->buildReportData($user, $type, $filters);

        return view('reports.print', [
            'type' => $type,
            'reportTitle' => self::REPORT_TYPES[$type],
            'filters' => $filters,
            'reportData' => $reportData,
            'generatedBy' => $user,
            'generatedAt' => now(),
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $user = $request->user();
        $type = (string) $request->query('type', 'summary');

        if (! array_key_exists($type, self::REPORT_TYPES)) {
            $type = 'summary';
        }

        $filters = $this->extractFilters($request);
        $reportData = $this->buildReportData($user, $type, $filters);
        $dateStamp = now()->format('Y-m-d_His');
        $filename = "canetrack_{$type}_report_{$dateStamp}.csv";

        return match ($type) {
            'farmers' => $this->csvExport->download(
                $filename,
                ['Farmer Code', 'Full Name', 'Contact Number', 'Address / Barangay', 'Registration Date', 'Status', 'Registered Farms'],
                $reportData['rows']->map(fn (Farmer $f): array => [
                    $f->farmer_code,
                    $f->full_name,
                    $f->contact_number ?? '',
                    $f->address_barangay ?? '',
                    $f->registration_date?->format('Y-m-d') ?? '',
                    $f->statusLabel(),
                    $f->farms_count,
                ])
            ),
            'plots' => $this->csvExport->download(
                $filename,
                ['Plot Code', 'Plot Name', 'Farm', 'Farmer', 'Location', 'Area (ha)', 'Sugarcane Variety', 'Status'],
                $reportData['rows']->map(fn (FarmPlot $p): array => [
                    $p->plot_code,
                    $p->name,
                    $p->farm?->name ?? '',
                    $p->farm?->farmer?->full_name ?? '',
                    $p->farm?->location ?? '',
                    number_format((float) $p->area_hectares, 2, '.', ''),
                    $p->sugarcane_variety ?? '',
                    $p->statusLabel(),
                ])
            ),
            'cycles' => $this->csvExport->download(
                $filename,
                ['Cycle Code', 'Cycle Name', 'Plot', 'Farm', 'Crop Type', 'Planting Date', 'Expected Harvest', 'Actual Harvest', 'Status'],
                $reportData['rows']->map(fn (CroppingCycle $c): array => [
                    $c->cycle_code,
                    $c->cycle_name,
                    $c->farmPlot?->name ?? '',
                    $c->farmPlot?->farm?->name ?? '',
                    $c->cropTypeLabel(),
                    $c->planting_date?->format('Y-m-d') ?? '',
                    $c->expected_harvest_date?->format('Y-m-d') ?? '',
                    $c->actual_harvest_date?->format('Y-m-d') ?? '',
                    $c->statusLabel(),
                ])
            ),
            'activities' => $this->csvExport->download(
                $filename,
                ['Date', 'Farm Plot', 'Cropping Cycle', 'Activity Type', 'Description', 'Responsible Person', 'Remarks'],
                $reportData['rows']->map(fn (CultivationActivity $a): array => [
                    $a->activity_date?->format('Y-m-d') ?? '',
                    $a->farmPlot?->name ?? '',
                    $a->croppingCycle?->cycle_code ?? '',
                    $a->activityTypeLabel(),
                    $a->description,
                    $a->responsible_person,
                    $a->remarks ?? '',
                ])
            ),
            'inputs' => $this->csvExport->download(
                $filename,
                ['Date Used', 'Farm Plot', 'Cropping Cycle', 'Input Name', 'Category', 'Quantity', 'Unit', 'Unit Cost (PHP)', 'Total Cost (PHP)', 'Remarks'],
                $reportData['rows']->map(fn (AgriculturalInput $i): array => [
                    $i->date_used?->format('Y-m-d') ?? '',
                    $i->farmPlot?->name ?? '',
                    $i->croppingCycle?->cycle_code ?? '',
                    $i->input_name,
                    $i->categoryLabel(),
                    number_format((float) $i->quantity, 3, '.', ''),
                    $i->unit,
                    number_format((float) $i->unit_cost, 2, '.', ''),
                    number_format((float) $i->total_cost, 2, '.', ''),
                    $i->remarks ?? '',
                ])
            ),
            'expenses' => $this->csvExport->download(
                $filename,
                ['Expense Date', 'Farm Plot', 'Cropping Cycle', 'Category', 'Description', 'Amount (PHP)', 'Cost Source', 'Remarks'],
                $reportData['rows']->map(fn (ProductionExpense $e): array => [
                    $e->expense_date?->format('Y-m-d') ?? '',
                    $e->farmPlot?->name ?? '',
                    $e->croppingCycle?->cycle_code ?? '',
                    $e->categoryLabel(),
                    $e->description,
                    number_format((float) $e->amount, 2, '.', ''),
                    $e->isLinkedToInput() ? 'Linked to Input (Excluded from Sum)' : 'Direct Production Expense',
                    $e->remarks ?? '',
                ])
            ),
            'harvests' => $this->csvExport->download(
                $filename,
                ['Harvest Date', 'Farm Plot', 'Cropping Cycle', 'Recorded Quantity', 'Unit', 'Normalized Quantity (kg)', 'Metric Tons (MT)', 'Remarks'],
                $reportData['rows']->map(fn (HarvestRecord $h): array => [
                    $h->harvest_date?->format('Y-m-d') ?? '',
                    $h->farmPlot?->name ?? '',
                    $h->croppingCycle?->cycle_code ?? '',
                    number_format((float) $h->quantity, 3, '.', ''),
                    $h->unit,
                    number_format((float) $h->quantity_kg, 3, '.', ''),
                    HarvestRecord::kilogramsToMetricTons($h->quantity_kg),
                    $h->remarks ?? '',
                ])
            ),
            default => $this->csvExport->download(
                $filename,
                ['Cycle Code', 'Cycle Name', 'Farm Plot', 'Farm', 'Farmer', 'Status', 'Activities', 'Input Cost (PHP)', 'Direct Expenses (PHP)', 'Total Expenses Without Duplication (PHP)', 'Total Harvest (kg)', 'Total Harvest (MT)'],
                $reportData['rows']->map(fn (array $row): array => [
                    $row['cycle_code'],
                    $row['cycle_name'],
                    $row['plot_name'],
                    $row['farm_name'],
                    $row['farmer_name'],
                    $row['status'],
                    $row['activities_count'],
                    $row['input_costs'],
                    $row['direct_expenses'],
                    $row['total_expenses'],
                    $row['harvest_kg'],
                    $row['harvest_mt'],
                ])
            ),
        };
    }

    /**
     * @return array<string, string>
     */
    private function extractFilters(Request $request): array
    {
        return [
            'farmer_id' => (string) $request->query('farmer_id', ''),
            'farm_plot_id' => (string) $request->query('farm_plot_id', ''),
            'cropping_cycle_id' => (string) $request->query('cropping_cycle_id', ''),
            'date_from' => (string) $request->query('date_from', ''),
            'date_to' => (string) $request->query('date_to', ''),
            'category' => (string) $request->query('category', ''),
        ];
    }

    /**
     * @param  array<string, string>  $filters
     * @return array<string, mixed>
     */
    private function buildReportData(User $user, string $type, array $filters): array
    {
        return match ($type) {
            'farmers' => [
                'rows' => Farmer::query()
                    ->accessibleBy($user)
                    ->withCount([
                        'farms' => fn ($q) => $q->accessibleBy($user),
                    ])
                    ->when($filters['farmer_id'] !== '', fn ($q) => $q->where('id', (int) $filters['farmer_id']))
                    ->when($filters['date_from'] !== '', fn ($q) => $q->whereDate('registration_date', '>=', $filters['date_from']))
                    ->when($filters['date_to'] !== '', fn ($q) => $q->whereDate('registration_date', '<=', $filters['date_to']))
                    ->orderBy('full_name')
                    ->get(),
            ],
            'plots' => [
                'rows' => FarmPlot::query()
                    ->accessibleBy($user)
                    ->with(['farm.farmer'])
                    ->when($filters['farmer_id'] !== '', fn ($q) => $q->whereHas('farm', fn ($f) => $f->where('farmer_id', (int) $filters['farmer_id'])))
                    ->when($filters['farm_plot_id'] !== '', fn ($q) => $q->where('id', (int) $filters['farm_plot_id']))
                    ->orderBy('plot_code')
                    ->get(),
            ],
            'cycles' => [
                'rows' => CroppingCycle::query()
                    ->accessibleBy($user)
                    ->with(['farmPlot.farm.farmer'])
                    ->when($filters['farmer_id'] !== '', fn ($q) => $q->whereHas('farmPlot.farm', fn ($f) => $f->where('farmer_id', (int) $filters['farmer_id'])))
                    ->when($filters['farm_plot_id'] !== '', fn ($q) => $q->where('farm_plot_id', (int) $filters['farm_plot_id']))
                    ->when($filters['cropping_cycle_id'] !== '', fn ($q) => $q->where('id', (int) $filters['cropping_cycle_id']))
                    ->when($filters['date_from'] !== '', fn ($q) => $q->whereDate('planting_date', '>=', $filters['date_from']))
                    ->when($filters['date_to'] !== '', fn ($q) => $q->whereDate('planting_date', '<=', $filters['date_to']))
                    ->orderByDesc('planting_date')
                    ->get(),
            ],
            'activities' => [
                'rows' => $this->metrics->applyRecordFilters(
                    CultivationActivity::query()->accessibleBy($user)->with(['farmPlot.farm', 'croppingCycle']),
                    $filters,
                    'activity_date'
                )
                    ->when($filters['category'] !== '', fn ($q) => $q->where('activity_type', $filters['category']))
                    ->orderByDesc('activity_date')
                    ->get(),
            ],
            'inputs' => (function () use ($user, $filters): array {
                $rows = $this->metrics->applyRecordFilters(
                    AgriculturalInput::query()->accessibleBy($user)->with(['farmPlot.farm', 'croppingCycle']),
                    $filters,
                    'date_used'
                )
                    ->when($filters['category'] !== '', fn ($q) => $q->where('input_category', $filters['category']))
                    ->orderByDesc('date_used')
                    ->get();

                $totalCost = '0.00';
                foreach ($rows as $row) {
                    $totalCost = bcadd($totalCost, number_format((float) $row->total_cost, 2, '.', ''), 2);
                }

                return [
                    'rows' => $rows,
                    'total_cost' => $totalCost,
                ];
            })(),
            'expenses' => (function () use ($user, $filters): array {
                $rows = $this->metrics->applyRecordFilters(
                    ProductionExpense::query()->accessibleBy($user)->with(['farmPlot.farm', 'croppingCycle', 'agriculturalInput']),
                    $filters,
                    'expense_date'
                )
                    ->when($filters['category'] !== '', fn ($q) => $q->where('category', $filters['category']))
                    ->orderByDesc('expense_date')
                    ->get();

                return [
                    'rows' => $rows,
                    'summary' => $this->metrics->getExpenseSummary($user, $filters),
                ];
            })(),
            'harvests' => (function () use ($user, $filters): array {
                $rows = $this->metrics->applyRecordFilters(
                    HarvestRecord::query()->accessibleBy($user)->with(['farmPlot.farm', 'croppingCycle']),
                    $filters,
                    'harvest_date'
                )
                    ->orderByDesc('harvest_date')
                    ->get();

                return [
                    'rows' => $rows,
                    'summary' => $this->metrics->getHarvestSummary($user, $filters),
                ];
            })(),
            default => (function () use ($user, $filters): array {
                $cycles = CroppingCycle::query()
                    ->accessibleBy($user)
                    ->with(['farmPlot.farm.farmer'])
                    ->when($filters['farmer_id'] !== '', fn ($q) => $q->whereHas('farmPlot.farm', fn ($f) => $f->where('farmer_id', (int) $filters['farmer_id'])))
                    ->when($filters['farm_plot_id'] !== '', fn ($q) => $q->where('farm_plot_id', (int) $filters['farm_plot_id']))
                    ->when($filters['cropping_cycle_id'] !== '', fn ($q) => $q->where('id', (int) $filters['cropping_cycle_id']))
                    ->orderByDesc('planting_date')
                    ->get();

                $cycleIds = $cycles->pluck('id')->all();
                $activitiesByCycle = collect();
                $inputsByCycle = collect();
                $directByCycle = collect();
                $harvestsByCycle = collect();

                if ($cycleIds !== []) {
                    $activitiesByCycle = $this->metrics->applyRecordFilters(
                        CultivationActivity::query()->accessibleBy($user)->whereIn('cropping_cycle_id', $cycleIds),
                        $filters,
                        'activity_date'
                    )
                        ->selectRaw('cropping_cycle_id, COUNT(*) as agg_count')
                        ->groupBy('cropping_cycle_id')
                        ->pluck('agg_count', 'cropping_cycle_id');

                    if ($filters['category'] === '') {
                        $inputsByCycle = $this->metrics->applyRecordFilters(
                            AgriculturalInput::query()->accessibleBy($user)->whereIn('cropping_cycle_id', $cycleIds),
                            $filters,
                            'date_used'
                        )
                            ->get(['cropping_cycle_id', 'total_cost'])
                            ->groupBy('cropping_cycle_id');
                    }

                    $directQuery = $this->metrics->applyRecordFilters(
                        ProductionExpense::query()->accessibleBy($user)->directOnly()->whereIn('cropping_cycle_id', $cycleIds),
                        $filters,
                        'expense_date'
                    );
                    if ($filters['category'] !== '') {
                        $directQuery->where('category', $filters['category']);
                    }
                    $directByCycle = $directQuery->get(['cropping_cycle_id', 'amount'])->groupBy('cropping_cycle_id');

                    $harvestsByCycle = $this->metrics->applyRecordFilters(
                        HarvestRecord::query()->accessibleBy($user)->whereIn('cropping_cycle_id', $cycleIds),
                        $filters,
                        'harvest_date'
                    )
                        ->get(['cropping_cycle_id', 'quantity_kg'])
                        ->groupBy('cropping_cycle_id');
                }

                $hasDateRange = $filters['date_from'] !== '' || $filters['date_to'] !== '';

                $summaryRows = $cycles->map(function (CroppingCycle $cycle) use ($activitiesByCycle, $inputsByCycle, $directByCycle, $harvestsByCycle): array {
                    $actCount = (int) ($activitiesByCycle[$cycle->id] ?? 0);

                    $inputCost = '0.00';
                    foreach ($inputsByCycle->get($cycle->id, collect()) as $inp) {
                        $inputCost = bcadd($inputCost, number_format((float) $inp->total_cost, 2, '.', ''), 2);
                    }

                    $directCost = '0.00';
                    foreach ($directByCycle->get($cycle->id, collect()) as $exp) {
                        $directCost = bcadd($directCost, number_format((float) $exp->amount, 2, '.', ''), 2);
                    }

                    $totalExpenses = bcadd($directCost, $inputCost, 2);

                    $harvestKg = '0.000';
                    foreach ($harvestsByCycle->get($cycle->id, collect()) as $harv) {
                        $harvestKg = bcadd($harvestKg, number_format((float) $harv->quantity_kg, 3, '.', ''), 3);
                    }

                    return [
                        'cycle_id' => $cycle->id,
                        'cycle_code' => $cycle->cycle_code,
                        'cycle_name' => $cycle->cycle_name,
                        'plot_name' => $cycle->farmPlot?->name ?? 'N/A',
                        'farm_name' => $cycle->farmPlot?->farm?->name ?? 'N/A',
                        'farmer_name' => $cycle->farmPlot?->farm?->farmer?->full_name ?? 'N/A',
                        'status' => $cycle->statusLabel(),
                        'activities_count' => $actCount,
                        'input_costs' => $inputCost,
                        'direct_expenses' => $directCost,
                        'total_expenses' => $totalExpenses,
                        'harvest_kg' => $harvestKg,
                        'harvest_mt' => HarvestRecord::kilogramsToMetricTons($harvestKg),
                    ];
                })->when($hasDateRange, function ($rows) {
                    return $rows->filter(fn (array $row): bool => $row['activities_count'] > 0
                        || bccomp($row['total_expenses'], '0.00', 2) > 0
                        || bccomp($row['harvest_kg'], '0.000', 3) > 0
                    )->values();
                });

                return [
                    'rows' => $summaryRows,
                    'expense_summary' => $this->metrics->getExpenseSummary($user, $filters),
                    'harvest_summary' => $this->metrics->getHarvestSummary($user, $filters),
                ];
            })(),
        };
    }
}
