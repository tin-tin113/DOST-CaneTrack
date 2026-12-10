<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductionExpenseRequest;
use App\Models\AgriculturalInput;
use App\Models\CroppingCycle;
use App\Models\FarmPlot;
use App\Models\ProductionExpense;
use App\Services\ProductionMetricsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductionExpenseController extends Controller
{
    public function __construct(public ProductionMetricsService $metrics) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', ProductionExpense::class);

        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $plotId = (string) $request->query('farm_plot_id', '');
        $cycleId = (string) $request->query('cropping_cycle_id', '');
        $category = (string) $request->query('category', '');
        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');

        $expenses = ProductionExpense::query()
            ->accessibleBy($user)
            ->with(['farmPlot.farm', 'croppingCycle', 'agriculturalInput', 'recorder'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('description', 'like', "%{$search}%")
                        ->orWhere('remarks', 'like', "%{$search}%");
                });
            })
            ->when($plotId !== '', fn ($query) => $query->where('farm_plot_id', (int) $plotId))
            ->when($cycleId !== '', fn ($query) => $query->where('cropping_cycle_id', (int) $cycleId))
            ->when($category !== '', fn ($query) => $query->where('category', $category))
            ->when($dateFrom !== '', fn ($query) => $query->whereDate('expense_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($query) => $query->whereDate('expense_date', '<=', $dateTo))
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $summary = $this->metrics->getExpenseSummary($user, [
            'search' => $search,
            'farm_plot_id' => $plotId,
            'cropping_cycle_id' => $cycleId,
            'category' => $category,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ]);

        return view('production-expenses.index', [
            'expenses' => $expenses,
            'summary' => $summary,
            'plots' => FarmPlot::query()->accessibleBy($user)->with('farm')->orderBy('plot_code')->get(),
            'cycles' => CroppingCycle::query()->accessibleBy($user)->with('farmPlot')->orderByDesc('planting_date')->get(),
            'filters' => compact('search', 'plotId', 'cycleId', 'category', 'dateFrom', 'dateTo'),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', ProductionExpense::class);

        $user = $request->user();

        return view('production-expenses.create', [
            'plots' => FarmPlot::query()->accessibleBy($user)->with('farm')->orderBy('plot_code')->get(),
            'cycles' => CroppingCycle::query()->accessibleBy($user)->orderByDesc('planting_date')->get(),
            'inputs' => AgriculturalInput::query()->accessibleBy($user)->with('croppingCycle')->orderByDesc('date_used')->get(),
            'selectedPlotId' => $request->query('farm_plot_id'),
            'selectedCycleId' => $request->query('cropping_cycle_id'),
        ]);
    }

    public function store(StoreProductionExpenseRequest $request): RedirectResponse
    {
        $this->authorize('create', ProductionExpense::class);

        $data = $request->validated();
        $data['recorded_by'] = $request->user()->id;

        ProductionExpense::query()->create($data);

        return redirect()
            ->route('production-expenses.index')
            ->with('success', 'Production expense recorded successfully.');
    }

    public function show(ProductionExpense $productionExpense): View
    {
        $this->authorize('view', $productionExpense);
        $productionExpense->load(['farmPlot.farm.farmer', 'croppingCycle', 'agriculturalInput', 'recorder']);

        return view('production-expenses.show', [
            'expense' => $productionExpense,
        ]);
    }

    public function edit(Request $request, ProductionExpense $productionExpense): View
    {
        $this->authorize('update', $productionExpense);

        $user = $request->user();

        return view('production-expenses.edit', [
            'expense' => $productionExpense,
            'plots' => FarmPlot::query()->accessibleBy($user)->with('farm')->orderBy('plot_code')->get(),
            'cycles' => CroppingCycle::query()->accessibleBy($user)->orderByDesc('planting_date')->get(),
            'inputs' => AgriculturalInput::query()->accessibleBy($user)->with('croppingCycle')->orderByDesc('date_used')->get(),
        ]);
    }

    public function update(StoreProductionExpenseRequest $request, ProductionExpense $productionExpense): RedirectResponse
    {
        $this->authorize('update', $productionExpense);

        $productionExpense->update($request->validated());

        return redirect()
            ->route('production-expenses.index')
            ->with('success', 'Production expense updated successfully.');
    }

    public function destroy(ProductionExpense $productionExpense): RedirectResponse
    {
        $this->authorize('delete', $productionExpense);

        if ($productionExpense->croppingCycle?->status === CroppingCycle::STATUS_CLOSED) {
            return redirect()
                ->route('production-expenses.index')
                ->with('error', 'Cannot delete a production expense belonging to a Closed cropping cycle.');
        }

        $productionExpense->delete();

        return redirect()
            ->route('production-expenses.index')
            ->with('success', 'Production expense deleted successfully.');
    }
}
