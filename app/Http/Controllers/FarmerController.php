<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFarmerRequest;
use App\Http\Requests\UpdateFarmerRequest;
use App\Models\Farmer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FarmerController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Farmer::class);

        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $farmers = Farmer::query()
            ->accessibleBy($request->user())
            ->withCount([
                'farms' => fn ($query) => $query->accessibleBy($request->user()),
                'plots' => fn ($query) => $query->accessibleBy($request->user()),
            ])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('full_name', 'like', "%{$search}%")
                        ->orWhere('farmer_code', 'like', "%{$search}%")
                        ->orWhere('address_barangay', 'like', "%{$search}%")
                        ->orWhere('contact_number', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->orderBy('full_name')
            ->paginate(12)
            ->withQueryString();

        return view('farmers.index', [
            'farmers' => $farmers,
            'filters' => compact('search', 'status'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Farmer::class);

        return view('farmers.create', [
            'suggestedCode' => Farmer::generateNextCode(),
        ]);
    }

    public function store(StoreFarmerRequest $request): RedirectResponse
    {
        $this->authorize('create', Farmer::class);

        $farmer = Farmer::query()->create($request->validated());

        return redirect()
            ->route('farmers.show', $farmer)
            ->with('success', "Farmer {$farmer->full_name} registered successfully.");
    }

    public function show(Request $request, Farmer $farmer): View
    {
        $this->authorize('view', $farmer);

        $user = $request->user();

        $farms = $farmer->farms()
            ->accessibleBy($user)
            ->with(['plots', 'assignedUsers'])
            ->orderBy('name')
            ->get();

        return view('farmers.show', [
            'farmer' => $farmer,
            'farms' => $farms,
        ]);
    }

    public function edit(Farmer $farmer): View
    {
        $this->authorize('update', $farmer);

        return view('farmers.edit', [
            'farmer' => $farmer,
        ]);
    }

    public function update(UpdateFarmerRequest $request, Farmer $farmer): RedirectResponse
    {
        $this->authorize('update', $farmer);

        $farmer->update($request->validated());

        return redirect()
            ->route('farmers.show', $farmer)
            ->with('success', "Farmer {$farmer->full_name} updated successfully.");
    }

    public function destroy(Farmer $farmer): RedirectResponse
    {
        $this->authorize('delete', $farmer);

        if ($farmer->hasDependentRecords()) {
            return redirect()
                ->route('farmers.index')
                ->with('error', "Cannot delete {$farmer->full_name} because one or more farms are associated with this farmer. Reassign or remove linked farms first.");
        }

        $name = $farmer->full_name;
        $farmer->delete();

        return redirect()
            ->route('farmers.index')
            ->with('success', "Farmer {$name} deleted successfully.");
    }
}
