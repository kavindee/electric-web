<?php

namespace App\Livewire\Settings;

use App\Models\User;
use App\Support\PermissionModules;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use App\Services\ActivityLogService;

class UserForm extends Component
{
    public ?User $user = null;
    public bool $isSelf = false;

    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $password = '';
    public bool $is_active = true;
    public ?int $roleId = null;
    public array $overrides = []; // effective yes/no per permission, shown to the person editing

    public function mount(?User $user = null): void
    {
        $this->authorize('manage users');

        if ($user && $user->exists) {
            $this->user = $user;
            $this->isSelf = $user->id === auth()->id();

            $this->name = $user->name;
            $this->email = $user->email;
            $this->phone = $user->phone ?? '';
            $this->is_active = $user->is_active;
            $this->roleId = $user->roles->first()?->id;

            $this->computeEffectiveOverrides($user->getDirectPermissions()->pluck('name')->toArray(), $user->deniedPermissions()->pluck('name')->toArray());
        } else {
            $this->is_active = true;
            $this->computeEffectiveOverrides([], []);
        }
    }

    /**
     * Effective = would this user actually be able to do this right now?
     * (role grants it AND not denied) OR (explicitly granted directly)
     * The checkbox always shows this — never Spatie's raw grant/deny state.
     */
    protected function computeEffectiveOverrides(array $directGrants, array $denials): void
    {
        $rolePermissions = $this->roleId
            ? Role::find($this->roleId)?->permissions->pluck('name')->toArray() ?? []
            : [];

        foreach (PermissionModules::forUsers() as $permissions) {
            foreach ($permissions as $permission) {
                $inRole = in_array($permission, $rolePermissions);
                $denied = in_array($permission, $denials);
                $granted = in_array($permission, $directGrants);

                $this->overrides[$permission] = $granted || ($inRole && ! $denied);
            }
        }
    }

    public function updatedRoleId(): void
    {
        // Recompute against the newly selected role's defaults.
        // Any unsaved checkbox edits are reset to that role's baseline —
        // this keeps the screen predictable rather than trying to preserve
        // edits across a role switch.
        $directGrants = $this->user ? $this->user->getDirectPermissions()->pluck('name')->toArray() : [];
        $denials = $this->user ? $this->user->deniedPermissions()->pluck('name')->toArray() : [];
        $this->computeEffectiveOverrides($directGrants, $denials);
    }

    public function toggleModule(string $module): void
    {
        $permissions = PermissionModules::forUsers()[$module] ?? [];
        $allSelected = collect($permissions)->every(fn ($p) => $this->overrides[$p] ?? false);
        $newValue = ! $allSelected;

        foreach ($permissions as $permission) {
            $this->overrides[$permission] = $newValue;
        }
    }

    public function save(): void
    {
        $this->authorize('manage users');

        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . ($this->user?->id ?? 'NULL'),
            'phone' => 'nullable|string|max:20',
            'roleId' => 'required|exists:roles,id',
        ];

        if (! $this->user) {
            $rules['password'] = 'required|string|min:8';
        } elseif ($this->password !== '') {
            $rules['password'] = 'string|min:8';
        }

        $validated = $this->validate($rules);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?: null,
        ];

        if (! $this->isSelf) {
            $data['is_active'] = $this->is_active;
        }

        if (! empty($validated['password'] ?? null)) {
            $data['password'] = Hash::make($validated['password']);
        }

        $isNewUser = ! $this->user;
        $previousRoleName = $this->user?->roles->first()?->name;

        if ($this->user) {
            $this->user->update($data);
        } else {
            $data['password'] = Hash::make($validated['password']);
            $data['is_active'] = true;
            $data['theme_preference'] = 'light';
            $this->user = User::create($data);
        }

        $role = Role::findOrFail($this->roleId);

        if (! $this->isSelf) {
            $this->user->syncRoles([$role->name]);
        }

        $rolePermissionNames = $role->permissions->pluck('name')->toArray();

        $grants = [];
        $denials = [];

        foreach ($this->overrides as $permission => $checked) {
            $inRole = in_array($permission, $rolePermissionNames);

            if ($checked && ! $inRole) {
                $grants[] = $permission;
            } elseif (! $checked && $inRole) {
                $denials[] = $permission;
            }
        }

        $this->user->syncPermissions($grants);
        $this->user->deniedPermissions()->sync(
            Permission::whereIn('name', $denials)->pluck('id')
        );

        // Logging — separate entries for create vs. role change vs. permission override,
        // so the audit trail reads clearly rather than one vague "user updated" line.
        $logService = app(ActivityLogService::class);

        if ($isNewUser) {
            $logService->log(
                action: 'created',
                description: "Created user '{$this->user->name}' with role '{$role->name}'",
                subject: $this->user,
            );
        } else {
            $logService->log(
                action: 'updated',
                description: "Updated user '{$this->user->name}'",
                subject: $this->user,
            );

            if (! $this->isSelf && $previousRoleName !== $role->name) {
                $logService->log(
                    action: 'updated',
                    description: "Changed role for '{$this->user->name}' from '{$previousRoleName}' to '{$role->name}'",
                    subject: $this->user,
                );
            }
        }

        if (! empty($grants) || ! empty($denials)) {
            $logService->log(
                action: 'updated',
                description: "Adjusted permission overrides for '{$this->user->name}'"
                    . (! empty($grants) ? ' — granted: ' . implode(', ', $grants) : '')
                    . (! empty($denials) ? ' — denied: ' . implode(', ', $denials) : ''),
                subject: $this->user,
            );
        }

        $this->dispatch('toast', message: 'User ' . ($this->user->wasRecentlyCreated ? 'created' : 'updated') . ' successfully.');
        $this->redirect(route('settings.users.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.settings.user-form', [
            'roles' => Role::orderBy('name')->get(),
            'moduleGroups' => PermissionModules::forUsers(),
        ]);
    }
}