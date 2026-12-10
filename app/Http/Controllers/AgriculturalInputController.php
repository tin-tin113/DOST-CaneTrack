<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAgriculturalInputRequest;
use App\Models\AgriculturalInput;
use App\Models\CroppingCycle;
use App\Models\FarmPlot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AgriculturalInputController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', AgriculturalInput::class);

        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $plotId = (string) $request->query('farm_plot_id', '');
        $cycleId = (string) $request->query('cropping_cycle_id', '');
        $category = (string) $request->query('input_category', '');
        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');

        $baseQuery = AgriculturalInput::query()
            ->accessibleBy($user)
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('input_name', 'like', "%{$search}%")
                        ->orWhere('remarks', 'like', "%{$search}%");
                });
            })
            ->when($plotId !== '', fn ($query) => $query->where('farm_plot_id', (int) $plotId))
            ->when($cycleId !== '', fn ($query) => $query->where('cropping_cycle_id', (int) $cycleId))
            ->when($category !== '', fn ($query) => $query->where('input_category', $category))
            ->when($dateFrom !== '', fn ($query) => $query->whereDate('date_used', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($query) => $query->whereDate('date_used', '<=', $dateTo));

        $filteredTotalCost = '0.00';
        foreach ((clone $baseQuery)->pluck('total_cost') as $cost) {
            $filteredTotalCost = bcadd($filteredTotalCost, number_format((float) $cost, 2, '.', ''), 2);
        }

        $inputs = $baseQuery
            ->with(['farmPlot.farm', 'croppingCycle', 'recorder'])
            ->orderByDesc('date_used')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('agricultural-inputs.index', [
            'inputs' => $inputs,
            'filteredTotalCost' => $filteredTotalCost,
            'plots' => FarmPlot::query()->accessibleBy($user)->with('farm')->orderBy('plot_code')->get(),
            'cycles' => CroppingCycle::query()->accessibleBy($user)->with('farmPlot')->orderByDesc('planting_date')->get(),
            'filters' => compact('search', 'plotId', 'cycleId', 'category', 'dateFrom', 'dateTo'),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', AgriculturalInput::class);

        $user = $request->user();

        return view('agricultural-inputs.create', [
            'plots' => FarmPlot::query()->accessibleBy($user)->with('farm')->orderBy('plot_code')->get(),
            'cycles' => CroppingCycle::query()->accessibleBy($user)->orderByDesc('planting_date')->get(),
            'selectedPlotId' => $request->query('farm_plot_id'),
            'selectedCycleId' => $request->query('cropping_cycle_id'),
        ]);
    }

    public function store(StoreAgriculturalInputRequest $request): RedirectResponse
    {
        $this->authorize('create', AgriculturalInput::class);

        $data = $request->validated();
        $data['recorded_by'] = $request->user()->id;
        $data['total_cost'] = AgriculturalInput::calculateTotalCost($data['quantity'], $data['unit_cost']);

        AgriculturalInput::query()->create($data);

        return redirect()
            ->route('agricultural-inputs.index')
            ->with('success', 'Agricultural input recorded and total cost calculated automatically.');
    }

    public function show(AgriculturalInput $agriculturalInput): View
    {
        $this->authorize('view', $agriculturalInput);
        $agriculturalInput->load(['farmPlot.farm.farmer', 'croppingCycle', 'recorder', 'linkedExpenses']);

        return view('agricultural-inputs.show', [
            'input' => $agriculturalInput,
        ]);
    }

    public function edit(Request $request, AgriculturalInput $agriculturalInput): View
    {
        $this->authorize('update', $agriculturalInput);

        $user = $request->user();

        return view('agricultural-inputs.edit', [
            'input' => $agriculturalInput,
            'plots' => FarmPlot::query()->accessibleBy($user)->with('farm')->orderBy('plot_code')->get(),
            'cycles' => CroppingCycle::query()->accessibleBy($user)->orderByDesc('planting_date')->get(),
        ]);
    }

    public function update(StoreAgriculturalInputRequest $request, AgriculturalInput $agriculturalInput): RedirectResponse
    {
        $this->authorize('update', $agriculturalInput);

        $data = $request->validated();
        $data['total_cost'] = AgriculturalInput::calculateTotalCost($data['quantity'], $data['unit_cost']);

        $agriculturalInput->update($data);

        return redirect()
            ->route('agricultural-inputs.index')
            ->with('success', 'Agricultural input updated successfully.');
    }

    public function destroy(AgriculturalInput $agriculturalInput): RedirectResponse
    {
        $this->authorize('delete', $agriculturalInput);

        if ($agriculturalInput->croppingCycle?->status === CroppingCycle::STATUS_CLOSED) {
            return redirect()
                ->route('agricultural-inputs.index')
                ->with('error', 'Cannot delete an agricultural input belonging to a Closed cropping cycle.');
        }

        if ($agriculturalInput->hasDependentRecords()) {
            return redirect()
                ->route('agricultural-inputs.index')
                ->with('error', "Cannot delete input '{$agriculturalInput->input_name}' because one or more production expense receipts are linked to it. Unlink or delete the linked expense record(s) first.");
        }

        $agriculturalInput->delete();

        return redirect()
            ->route('agricultural-inputs.index')
            ->with('success', 'Agricultural input deleted successfully.');
    }
}
