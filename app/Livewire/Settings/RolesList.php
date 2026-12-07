<?php

namespace App\Livewire\Settings;

use Livewire\Component;
use Spatie\Permission\Models\Role;

class RolesList extends Component
{
    public function mount(): void
    {
        $this->authorize('manage roles');
    }

    public function render()
    {
        $roles = Role::withCount('permissions')->orderBy('name')->get();

        return view('livewire.settings.roles-list', [
            'roles' => $roles,
        ]);
    }
}