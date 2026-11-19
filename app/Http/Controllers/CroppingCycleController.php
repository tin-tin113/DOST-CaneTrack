<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCroppingCycleRequest;
use App\Http\Requests\UpdateCroppingCycleRequest;
use App\Models\CroppingCycle;
use App\Models\FarmPlot;
use App\Services\ProductionMetricsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CroppingCycleController extends Controller
{
    public function __construct(public ProductionMetricsService $metrics) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', CroppingCycle::class);

        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $plotId = (string) $request->query('farm_plot_id', '');
        $status = (string) $request->query('status', '');

        $cycles = CroppingCycle::query()
            ->accessibleBy($user)
            ->with(['farmPlot.farm.farmer'])
            ->withCount(['cultivationActivities', 'agriculturalInputs', 'productionExpenses', 'harvestRecords'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('cycle_name', 'like', "%{$search}%")
                        ->orWhere('cycle_code', 'like', "%{$search}%")
                        ->orWhere('crop_type', 'like', "%{$search}%");
                });
            })
            ->when($plotId !== '', fn ($query) => $query->where('farm_plot_id', (int) $plotId))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->orderByDesc('planting_date')
            ->paginate(12)
            ->withQueryString();

        return view('cropping-cycles.index', [
            'cycles' => $cycles,
            'plots' => FarmPlot::query()->accessibleBy($user)->with('farm')->orderBy('plot_code')->get(),
            'filters' => compact('search', 'plotId', 'status'),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', CroppingCycle::class);

        return view('cropping-cycles.create', [
            'suggestedCode' => CroppingCycle::generateNextCode(),
            'plots' => FarmPlot::query()->with('farm.farmer')->orderBy('plot_code')->get(),
            'selectedPlotId' => $request->query('farm_plot_id'),
        ]);
    }

    public function store(StoreCroppingCycleRequest $request): RedirectResponse
    {
        $this->authorize('create', CroppingCycle::class);

        $cycle = CroppingCycle::query()->create($request->validated());

        return redirect()
            ->route('cropping-cycles.show', $cycle)
            ->with('success', "Cropping cycle {$cycle->cycle_code} created successfully.");
    }

    public function show(Request $request, CroppingCycle $croppingCycle): View
    {
        $this->authorize('view', $croppingCycle);

        $croppingCycle->load([
            'farmPlot.farm.farmer',
            'cultivationActivities' => fn ($query) => $query->orderByDesc('activity_date'),
            'agriculturalInputs' => fn ($query) => $query->orderByDesc('date_used'),
            'productionExpenses' => fn ($query) => $query->with('agriculturalInput')->orderByDesc('expense_date'),
            'harvestRecords' => fn ($query) => $query->orderByDesc('harvest_date'),
        ]);

        $expenseSummary = $this->metrics->getExpenseSummary($request->user(), ['cropping_cycle_id' => $croppingCycle->id]);
        $harvestSummary = $this->metrics->getHarvestSummary($request->user(), ['cropping_cycle_id' => $croppingCycle->id]);

        return view('cropping-cycles.show', [
            'cycle' => $croppingCycle,
            'expenseSummary' => $expenseSummary,
            'harvestSummary' => $harvestSummary,
        ]);
    }

    public function edit(CroppingCycle $croppingCycle): View
    {
        $this->authorize('update', $croppingCycle);

        return view('cropping-cycles.edit', [
            'cycle' => $croppingCycle,
            'plots' => FarmPlot::query()->with('farm.farmer')->orderBy('plot_code')->get(),
        ]);
    }

    public function update(UpdateCroppingCycleRequest $request, CroppingCycle $croppingCycle): RedirectResponse
    {
        $this->authorize('update', $croppingCycle);

        $croppingCycle->update($request->validated());

        return redirect()
            ->route('cropping-cycles.show', $croppingCycle)
            ->with('success', "Cropping cycle {$croppingCycle->cycle_code} updated successfully.");
    }

    public function destroy(CroppingCycle $croppingCycle): RedirectResponse
    {
        $this->authorize('delete', $croppingCycle);

        if ($croppingCycle->hasDependentRecords()) {
            return redirect()
                ->route('cropping-cycles.index')
                ->with('error', "Cannot delete cropping cycle {$croppingCycle->cycle_code} because it has linked activities, inputs, expenses, or harvest records.");
        }

        $code = $croppingCycle->cycle_code;
        $croppingCycle->delete();

        return redirect()
            ->route('cropping-cycles.index')
            ->with('success', "Cropping cycle {$code} deleted successfully.");
    }
}
