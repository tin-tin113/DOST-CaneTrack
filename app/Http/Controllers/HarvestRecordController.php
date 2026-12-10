<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreHarvestRecordRequest;
use App\Models\CroppingCycle;
use App\Models\FarmPlot;
use App\Models\HarvestRecord;
use App\Services\ProductionMetricsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HarvestRecordController extends Controller
{
    public function __construct(public ProductionMetricsService $metrics) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', HarvestRecord::class);

        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $plotId = (string) $request->query('farm_plot_id', '');
        $cycleId = (string) $request->query('cropping_cycle_id', '');
        $unit = (string) $request->query('unit', '');
        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');

        $harvests = HarvestRecord::query()
            ->accessibleBy($user)
            ->with(['farmPlot.farm.farmer', 'croppingCycle', 'recorder'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('remarks', 'like', "%{$search}%")
                        ->orWhereHas('farmPlot', fn ($p) => $p->where('name', 'like', "%{$search}%")->orWhere('plot_code', 'like', "%{$search}%"))
                        ->orWhereHas('croppingCycle', fn ($c) => $c->where('cycle_name', 'like', "%{$search}%")->orWhere('cycle_code', 'like', "%{$search}%"));
                });
            })
            ->when($plotId !== '', fn ($query) => $query->where('farm_plot_id', (int) $plotId))
            ->when($cycleId !== '', fn ($query) => $query->where('cropping_cycle_id', (int) $cycleId))
            ->when($unit !== '', fn ($query) => $query->where('unit', $unit))
            ->when($dateFrom !== '', fn ($query) => $query->whereDate('harvest_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($query) => $query->whereDate('harvest_date', '<=', $dateTo))
            ->orderByDesc('harvest_date')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $summary = $this->metrics->getHarvestSummary($user, [
            'search' => $search,
            'farm_plot_id' => $plotId,
            'cropping_cycle_id' => $cycleId,
            'unit' => $unit,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ]);

        return view('harvest-records.index', [
            'harvests' => $harvests,
            'summary' => $summary,
            'plots' => FarmPlot::query()->accessibleBy($user)->with('farm')->orderBy('plot_code')->get(),
            'cycles' => CroppingCycle::query()->accessibleBy($user)->with('farmPlot')->orderByDesc('planting_date')->get(),
            'filters' => compact('search', 'plotId', 'cycleId', 'unit', 'dateFrom', 'dateTo'),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', HarvestRecord::class);

        $user = $request->user();

        return view('harvest-records.create', [
            'plots' => FarmPlot::query()->accessibleBy($user)->with('farm')->orderBy('plot_code')->get(),
            'cycles' => CroppingCycle::query()->accessibleBy($user)->orderByDesc('planting_date')->get(),
            'selectedPlotId' => $request->query('farm_plot_id'),
            'selectedCycleId' => $request->query('cropping_cycle_id'),
        ]);
    }

    public function store(StoreHarvestRecordRequest $request): RedirectResponse
    {
        $this->authorize('create', HarvestRecord::class);

        $data = $request->validated();
        $data['recorded_by'] = $request->user()->id;
        $data['quantity_kg'] = HarvestRecord::convertToKilograms($data['quantity'], $data['unit']);

        HarvestRecord::query()->create($data);

        return redirect()
            ->route('harvest-records.index')
            ->with('success', 'Harvest record saved and base-unit quantity (kg) calculated automatically.');
    }

    public function show(HarvestRecord $harvestRecord): View
    {
        $this->authorize('view', $harvestRecord);
        $harvestRecord->load(['farmPlot.farm.farmer', 'croppingCycle', 'recorder']);

        return view('harvest-records.show', [
            'harvest' => $harvestRecord,
        ]);
    }

    public function edit(Request $request, HarvestRecord $harvestRecord): View
    {
        $this->authorize('update', $harvestRecord);

        $user = $request->user();

        return view('harvest-records.edit', [
            'harvest' => $harvestRecord,
            'plots' => FarmPlot::query()->accessibleBy($user)->with('farm')->orderBy('plot_code')->get(),
            'cycles' => CroppingCycle::query()->accessibleBy($user)->orderByDesc('planting_date')->get(),
        ]);
    }

    public function update(StoreHarvestRecordRequest $request, HarvestRecord $harvestRecord): RedirectResponse
    {
        $this->authorize('update', $harvestRecord);

        $data = $request->validated();
        $data['quantity_kg'] = HarvestRecord::convertToKilograms($data['quantity'], $data['unit']);

        $harvestRecord->update($data);

        return redirect()
            ->route('harvest-records.index')
            ->with('success', 'Harvest record updated successfully.');
    }

    public function destroy(HarvestRecord $harvestRecord): RedirectResponse
    {
        $this->authorize('delete', $harvestRecord);

        if ($harvestRecord->croppingCycle?->status === CroppingCycle::STATUS_CLOSED) {
            return redirect()
                ->route('harvest-records.index')
                ->with('error', 'Cannot delete a harvest record belonging to a Closed cropping cycle.');
        }

        $harvestRecord->delete();

        return redirect()
            ->route('harvest-records.index')
            ->with('success', 'Harvest record deleted successfully.');
    }
}
