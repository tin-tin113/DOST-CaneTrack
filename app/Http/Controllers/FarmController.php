<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFarmRequest;
use App\Http\Requests\UpdateFarmRequest;
use App\Models\Farm;
use App\Models\Farmer;
use App\Models\FarmPlot;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FarmController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Farm::class);

        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $farmerId = (string) $request->query('farmer_id', '');
        $status = (string) $request->query('status', '');

        $farms = Farm::query()
            ->accessibleBy($user)
            ->with(['farmer', 'assignedUsers'])
            ->withCount('plots')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('farm_code', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%");
                });
            })
            ->when($farmerId !== '', fn ($query) => $query->where('farmer_id', (int) $farmerId))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->orderBy('name')
            ->paginate(10, ['*'], 'farms_page')
            ->withQueryString();

        $plotSearch = trim((string) $request->query('plot_search', ''));
        $farmId = (string) $request->query('farm_id', '');
        $plotStatus = (string) $request->query('plot_status', '');

        $plots = FarmPlot::query()
            ->accessibleBy($user)
            ->with(['farm.farmer'])
            ->withCount('croppingCycles')
            ->when($plotSearch !== '', function ($query) use ($plotSearch): void {
                $query->where(function ($sub) use ($plotSearch): void {
                    $sub->where('name', 'like', "%{$plotSearch}%")
                        ->orWhere('plot_code', 'like', "%{$plotSearch}%")
                        ->orWhere('sugarcane_variety', 'like', "%{$plotSearch}%");
                });
            })
            ->when($farmId !== '', fn ($query) => $query->where('farm_id', (int) $farmId))
            ->when($plotStatus !== '', fn ($query) => $query->where('status', $plotStatus))
            ->orderBy('plot_code')
            ->paginate(10, ['*'], 'plots_page')
            ->withQueryString();

        return view('farms.index', [
            'farms' => $farms,
            'plots' => $plots,
            'farmers' => Farmer::query()->accessibleBy($user)->orderBy('full_name')->get(),
            'allAccessibleFarms' => Farm::query()->accessibleBy($user)->orderBy('name')->get(),
            'filters' => compact('search', 'farmerId', 'status', 'plotSearch', 'farmId', 'plotStatus'),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Farm::class);

        return view('farms.create', [
            'suggestedCode' => Farm::generateNextCode(),
            'farmers' => Farmer::query()->orderBy('full_name')->get(),
            'recordkeepers' => User::query()->where('role', User::ROLE_RECORDKEEPER)->orderBy('name')->get(),
            'selectedFarmerId' => $request->query('farmer_id'),
        ]);
    }

    public function store(StoreFarmRequest $request): RedirectResponse
    {
        $this->authorize('create', Farm::class);

        $validated = $request->validated();

        $farm = DB::transaction(function () use ($validated): Farm {
            $farm = Farm::query()->create([
                'farm_code' => $validated['farm_code'],
                'farmer_id' => $validated['farmer_id'],
                'name' => $validated['name'],
                'location' => $validated['location'],
                'total_area_hectares' => $validated['total_area_hectares'] ?? null,
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
            ]);

            if (! empty($validated['recordkeeper_ids'])) {
                $syncData = [];
                foreach ($validated['recordkeeper_ids'] as $userId) {
                    $syncData[(int) $userId] = ['assigned_at' => now()];
                }
                $farm->assignedUsers()->sync($syncData);
            }

            return $farm;
        });

        return redirect()
            ->route('farms.show', $farm)
            ->with('success', "Farm {$farm->name} registered successfully.");
    }

    public function show(Farm $farm): View
    {
        $this->authorize('view', $farm);

        $farm->load(['farmer', 'assignedUsers', 'plots.croppingCycles']);

        return view('farms.show', [
            'farm' => $farm,
        ]);
    }

    public function edit(Farm $farm): View
    {
        $this->authorize('update', $farm);

        $farm->load('assignedUsers');

        return view('farms.edit', [
            'farm' => $farm,
            'farmers' => Farmer::query()->orderBy('full_name')->get(),
            'recordkeepers' => User::query()->where('role', User::ROLE_RECORDKEEPER)->orderBy('name')->get(),
            'assignedUserIds' => $farm->assignedUsers->pluck('id')->all(),
            'allocatedPlotArea' => round((float) $farm->plots()->sum('area_hectares'), 2),
        ]);
    }

    public function update(UpdateFarmRequest $request, Farm $farm): RedirectResponse
    {
        $this->authorize('update', $farm);

        $validated = $request->validated();

        DB::transaction(function () use ($farm, $validated): void {
            $farm->update([
                'farm_code' => $validated['farm_code'],
                'farmer_id' => $validated['farmer_id'],
                'name' => $validated['name'],
                'location' => $validated['location'],
                'total_area_hectares' => $validated['total_area_hectares'] ?? null,
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $existingAssigned = $farm->assignedUsers()->pluck('farm_user.assigned_at', 'users.id');
            $syncData = [];
            foreach ($validated['recordkeeper_ids'] ?? [] as $userId) {
                $id = (int) $userId;
                $syncData[$id] = ['assigned_at' => $existingAssigned->get($id) ?? now()];
            }
            $farm->assignedUsers()->sync($syncData);
        });

        return redirect()
            ->route('farms.show', $farm)
            ->with('success', "Farm {$farm->name} updated successfully.");
    }

    public function destroy(Farm $farm): RedirectResponse
    {
        $this->authorize('delete', $farm);

        if ($farm->hasDependentRecords()) {
            return redirect()
                ->route('farms.index')
                ->with('error', "Cannot delete {$farm->name} because it still has registered farm plots.");
        }

        $name = $farm->name;
        $farm->assignedUsers()->detach();
        $farm->delete();

        return redirect()
            ->route('farms.index')
            ->with('success', "Farm {$name} deleted successfully.");
    }
}
