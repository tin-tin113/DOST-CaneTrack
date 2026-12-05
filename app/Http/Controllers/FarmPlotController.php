<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFarmPlotRequest;
use App\Http\Requests\UpdateFarmPlotRequest;
use App\Models\Farm;
use App\Models\FarmPlot;
use App\Services\ProductionMetricsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FarmPlotController extends Controller
{
    public function __construct(public ProductionMetricsService $metrics) {}

    public function index(Request $request): RedirectResponse
    {
        return redirect()->route('farms.index', $request->query());
    }

    public function create(Request $request): View
    {
        $this->authorize('create', FarmPlot::class);

        return view('farm-plots.create', [
            'suggestedCode' => FarmPlot::generateNextCode(),
            'farms' => Farm::query()->with('farmer')->withSum('plots', 'area_hectares')->orderBy('name')->get(),
            'selectedFarmId' => $request->query('farm_id'),
        ]);
    }

    public function store(StoreFarmPlotRequest $request): RedirectResponse
    {
        $this->authorize('create', FarmPlot::class);

        $plot = FarmPlot::query()->create($request->validated());

        return redirect()
            ->route('farm-plots.show', $plot)
            ->with('success', "Farm plot {$plot->name} ({$plot->plot_code}) created successfully.");
    }

    public function show(Request $request, FarmPlot $farmPlot): View
    {
        $this->authorize('view', $farmPlot);

        $farmPlot->load([
            'farm.farmer',
            'croppingCycles' => fn ($query) => $query->orderByDesc('planting_date'),
            'cultivationActivities' => fn ($query) => $query->with('croppingCycle')->orderByDesc('activity_date')->limit(10),
            'agriculturalInputs' => fn ($query) => $query->with('croppingCycle')->orderByDesc('date_used')->limit(10),
            'productionExpenses' => fn ($query) => $query->with('croppingCycle')->orderByDesc('expense_date')->limit(10),
            'harvestRecords' => fn ($query) => $query->with('croppingCycle')->orderByDesc('harvest_date')->limit(10),
        ]);

        $expenseSummary = $this->metrics->getExpenseSummary($request->user(), ['farm_plot_id' => $farmPlot->id]);
        $harvestSummary = $this->metrics->getHarvestSummary($request->user(), ['farm_plot_id' => $farmPlot->id]);

        return view('farm-plots.show', [
            'plot' => $farmPlot,
            'expenseSummary' => $expenseSummary,
            'harvestSummary' => $harvestSummary,
        ]);
    }

    public function edit(FarmPlot $farmPlot): View
    {
        $this->authorize('update', $farmPlot);

        return view('farm-plots.edit', [
            'plot' => $farmPlot,
            'farms' => Farm::query()->with('farmer')->withSum('plots', 'area_hectares')->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateFarmPlotRequest $request, FarmPlot $farmPlot): RedirectResponse
    {
        $this->authorize('update', $farmPlot);

        $farmPlot->update($request->validated());

        return redirect()
            ->route('farm-plots.show', $farmPlot)
            ->with('success', "Farm plot {$farmPlot->name} updated successfully.");
    }

    public function destroy(FarmPlot $farmPlot): RedirectResponse
    {
        $this->authorize('delete', $farmPlot);

        if ($farmPlot->hasDependentRecords()) {
            return redirect()
                ->route('farms.index')
                ->with('error', "Cannot delete plot {$farmPlot->name} because it has linked cropping cycles or production records.");
        }

        $name = $farmPlot->name;
        $farmPlot->delete();

        return redirect()
            ->route('farms.index')
            ->with('success', "Farm plot {$name} deleted successfully.");
    }
}
