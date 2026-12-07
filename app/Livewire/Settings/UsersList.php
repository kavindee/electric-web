<?php

namespace App\Livewire\Settings;

use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;

class UsersList extends Component
{
    use WithPagination;

    public function mount(): void
    {
        $this->authorize('manage users');
    }

    public function toggleActive(int $userId): void
    {
        $this->authorize('manage users');

        $user = User::findOrFail($userId);

        if ($user->id === auth()->id()) {
            $this->dispatch('toast', message: "You can't deactivate your own account.");
            return;
        }

        $user->update(['is_active' => ! $user->is_active]);
        $this->dispatch('toast', message: $user->name . ($user->is_active ? ' activated.' : ' deactivated.'));
    }

    public function render()
    {
        $users = User::with('roles')->orderBy('name')->paginate(20);

        return view('livewire.settings.users-list', [
            'users' => $users,
        ]);
    }
}