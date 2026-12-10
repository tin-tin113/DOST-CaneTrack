<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCultivationActivityRequest;
use App\Models\CroppingCycle;
use App\Models\CultivationActivity;
use App\Models\Farmer;
use App\Models\FarmPlot;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CultivationActivityController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', CultivationActivity::class);

        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $plotId = (string) $request->query('farm_plot_id', '');
        $cycleId = (string) $request->query('cropping_cycle_id', '');
        $activityType = (string) $request->query('activity_type', '');
        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');

        $activities = CultivationActivity::query()
            ->accessibleBy($user)
            ->with(['farmPlot.farm', 'croppingCycle', 'recorder'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('description', 'like', "%{$search}%")
                        ->orWhere('other_activity_name', 'like', "%{$search}%")
                        ->orWhere('responsible_person', 'like', "%{$search}%")
                        ->orWhere('remarks', 'like', "%{$search}%");
                });
            })
            ->when($plotId !== '', fn ($query) => $query->where('farm_plot_id', (int) $plotId))
            ->when($cycleId !== '', fn ($query) => $query->where('cropping_cycle_id', (int) $cycleId))
            ->when($activityType !== '', fn ($query) => $query->where('activity_type', $activityType))
            ->when($dateFrom !== '', fn ($query) => $query->whereDate('activity_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($query) => $query->whereDate('activity_date', '<=', $dateTo))
            ->orderByDesc('activity_date')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('cultivation-activities.index', [
            'activities' => $activities,
            'plots' => FarmPlot::query()->accessibleBy($user)->with('farm')->orderBy('plot_code')->get(),
            'cycles' => CroppingCycle::query()->accessibleBy($user)->with('farmPlot')->orderByDesc('planting_date')->get(),
            'filters' => compact('search', 'plotId', 'cycleId', 'activityType', 'dateFrom', 'dateTo'),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', CultivationActivity::class);

        $user = $request->user();

        return view('cultivation-activities.create', [
            'plots' => FarmPlot::query()->accessibleBy($user)->with('farm')->orderBy('plot_code')->get(),
            'cycles' => CroppingCycle::query()->accessibleBy($user)->orderByDesc('planting_date')->get(),
            'responsibleSuggestions' => $this->getResponsiblePersonSuggestions($user),
            'selectedPlotId' => $request->query('farm_plot_id'),
            'selectedCycleId' => $request->query('cropping_cycle_id'),
        ]);
    }

    public function store(StoreCultivationActivityRequest $request): RedirectResponse
    {
        $this->authorize('create', CultivationActivity::class);

        $data = $request->validated();
        $data['recorded_by'] = $request->user()->id;
        $data['other_activity_name'] = $data['activity_type'] === CultivationActivity::TYPE_OTHER
            ? trim((string) ($data['other_activity_name'] ?? ''))
            : null;

        CultivationActivity::query()->create($data);

        return redirect()
            ->route('cultivation-activities.index')
            ->with('success', 'Cultivation activity recorded successfully.');
    }

    public function show(CultivationActivity $cultivationActivity): View
    {
        $this->authorize('view', $cultivationActivity);
        $cultivationActivity->load(['farmPlot.farm.farmer', 'croppingCycle', 'recorder']);

        return view('cultivation-activities.show', [
            'activity' => $cultivationActivity,
        ]);
    }

    public function edit(Request $request, CultivationActivity $cultivationActivity): View
    {
        $this->authorize('update', $cultivationActivity);

        $user = $request->user();

        return view('cultivation-activities.edit', [
            'activity' => $cultivationActivity,
            'plots' => FarmPlot::query()->accessibleBy($user)->with('farm')->orderBy('plot_code')->get(),
            'cycles' => CroppingCycle::query()->accessibleBy($user)->orderByDesc('planting_date')->get(),
            'responsibleSuggestions' => $this->getResponsiblePersonSuggestions($user),
        ]);
    }

    public function update(StoreCultivationActivityRequest $request, CultivationActivity $cultivationActivity): RedirectResponse
    {
        $this->authorize('update', $cultivationActivity);

        $data = $request->validated();
        $data['other_activity_name'] = $data['activity_type'] === CultivationActivity::TYPE_OTHER
            ? trim((string) ($data['other_activity_name'] ?? ''))
            : null;

        $cultivationActivity->update($data);

        return redirect()
            ->route('cultivation-activities.index')
            ->with('success', 'Cultivation activity updated successfully.');
    }

    public function destroy(CultivationActivity $cultivationActivity): RedirectResponse
    {
        $this->authorize('delete', $cultivationActivity);

        if ($cultivationActivity->croppingCycle?->status === CroppingCycle::STATUS_CLOSED) {
            return redirect()
                ->route('cultivation-activities.index')
                ->with('error', 'Cannot delete a cultivation activity belonging to a Closed cropping cycle.');
        }

        $cultivationActivity->delete();

        return redirect()
            ->route('cultivation-activities.index')
            ->with('success', 'Cultivation activity deleted successfully.');
    }

    /**
     * Gather deduplicated name suggestions for the Responsible Person autocomplete datalist.
     *
     * @return Collection<int, string>
     */
    private function getResponsiblePersonSuggestions(User $user): Collection
    {
        $farmerNames = Farmer::query()->accessibleBy($user)->pluck('full_name');
        $previousNames = CultivationActivity::query()
            ->accessibleBy($user)
            ->distinct()
            ->pluck('responsible_person');
        $userNames = $user->isAdmin()
            ? User::query()->where('is_active', true)->pluck('name')
            : collect([$user->name]);

        return $farmerNames
            ->merge($previousNames)
            ->merge($userNames)
            ->map(fn ($name): string => trim((string) $name))
            ->filter(fn (string $name): bool => $name !== '')
            ->unique()
            ->sort()
            ->values();
    }
}
