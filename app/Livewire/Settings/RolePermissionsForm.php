<?php

namespace App\Livewire\Settings;

use App\Support\PermissionModules;
use Livewire\Component;
use Spatie\Permission\Models\Role;
use App\Services\ActivityLogService;

class RolePermissionsForm extends Component
{
    public Role $role;
    public array $selected = [];

    public function mount(Role $role): void
    {
        $this->authorize('manage roles');

        if ($role->name === 'Super Admin') {
            abort(403, 'Super Admin permissions are not configurable — it bypasses permission checks entirely.');
        }

        $this->role = $role;
        $current = $role->permissions->pluck('name')->toArray();

        foreach (PermissionModules::forRole($role->name) as $permissions) {
            foreach ($permissions as $permission) {
                $this->selected[$permission] = in_array($permission, $current);
            }
        }
    }

    public function toggleModule(string $module): void
    {
        $permissions = PermissionModules::forRole($this->role->name)[$module] ?? [];
        $allSelected = collect($permissions)->every(fn ($p) => $this->selected[$p] ?? false);
        $newValue = ! $allSelected;

        foreach ($permissions as $permission) {
            $this->selected[$permission] = $newValue;
        }
    }

    public function save(): void
    {
        $this->authorize('manage roles');

        $before = $this->role->permissions->pluck('name')->sort()->values()->toArray();
        $permissionNames = collect($this->selected)->filter()->keys()
            ->intersect(collect(PermissionModules::forRole($this->role->name))->flatten())
            ->values()->toArray();

        $this->role->syncPermissions($permissionNames);

        $after = collect($permissionNames)->sort()->values()->toArray();

        app(ActivityLogService::class)->log(
            action: 'updated',
            description: "Updated permissions for role '{$this->role->name}'",
            changes: ['before' => $before, 'after' => $after],
        );

        $this->dispatch('toast', message: "Permissions updated for {$this->role->name}.");
    }

    public function render()
    {
        return view('livewire.settings.role-permissions-form', [
            'moduleGroups' => PermissionModules::forRole($this->role->name),
        ]);
    }
}