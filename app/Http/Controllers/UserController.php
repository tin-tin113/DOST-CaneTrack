<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Farm;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $search = trim((string) $request->query('search', ''));
        $role = (string) $request->query('role', '');
        $status = (string) $request->query('status', '');

        $users = User::query()
            ->with('assignedFarms')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($role !== '', fn ($query) => $query->where('role', $role))
            ->when($status !== '', fn ($query) => $query->where('is_active', $status === 'active'))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'filters' => compact('search', 'role', 'status'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('users.create', [
            'farms' => Farm::query()->with('farmer')->orderBy('name')->get(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'role' => $validated['role'],
                'is_active' => (bool) ($validated['is_active'] ?? true),
                'password' => Hash::make($validated['password']),
            ]);

            if ($user->isRecordkeeper() && ! empty($validated['farm_ids'])) {
                $syncData = [];
                foreach ($validated['farm_ids'] as $farmId) {
                    $syncData[(int) $farmId] = ['assigned_at' => now()];
                }
                $user->assignedFarms()->sync($syncData);
            }
        });

        return redirect()
            ->route('users.index')
            ->with('success', 'User account created successfully.');
    }

    public function show(User $user): View
    {
        $this->authorize('view', $user);
        $user->load('assignedFarms.farmer');

        return view('users.show', [
            'managedUser' => $user,
        ]);
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);
        $user->load('assignedFarms');

        return view('users.edit', [
            'managedUser' => $user,
            'farms' => Farm::query()->with('farmer')->orderBy('name')->get(),
            'assignedFarmIds' => $user->assignedFarms->pluck('id')->all(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $validated = $request->validated();

        // Prevent self-deactivation or self-demotion
        if ($request->user()->id === $user->id) {
            if ($validated['role'] !== User::ROLE_ADMIN) {
                return back()->withErrors(['role' => 'You cannot change your own administrator role.'])->withInput();
            }
            if (array_key_exists('is_active', $validated) && ! (bool) $validated['is_active']) {
                return back()->withErrors(['is_active' => 'You cannot deactivate your own account.'])->withInput();
            }
        }

        DB::transaction(function () use ($user, $validated): void {
            $updateData = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'role' => $validated['role'],
                'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $user->is_active,
            ];

            if (! empty($validated['password'])) {
                $updateData['password'] = Hash::make($validated['password']);
            }

            $user->update($updateData);

            if ($user->isRecordkeeper()) {
                $existingAssigned = $user->assignedFarms()->pluck('farm_user.assigned_at', 'farms.id');
                $syncData = [];
                foreach ($validated['farm_ids'] ?? [] as $farmId) {
                    $id = (int) $farmId;
                    $syncData[$id] = ['assigned_at' => $existingAssigned->get($id) ?? now()];
                }
                $user->assignedFarms()->sync($syncData);
            } else {
                $user->assignedFarms()->detach();
            }
        });

        return redirect()
            ->route('users.index')
            ->with('success', 'User account updated successfully.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        $this->authorize('toggleStatus', $user);

        $user->update([
            'is_active' => ! $user->is_active,
        ]);

        $label = $user->is_active ? 'activated' : 'deactivated';

        return redirect()
            ->route('users.index')
            ->with('success', "Account for {$user->name} has been {$label}.");
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $user->assignedFarms()->detach();
        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('success', 'User account deleted successfully.');
    }
}
