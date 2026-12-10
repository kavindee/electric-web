<?php

namespace App\Livewire\Settings;

use App\Services\ActivityLogService;
use App\Services\DataResetService;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class ResetData extends Component
{
    public bool $open = false;
    public string $password = '';
    public string $confirmation = '';

    public function show(): void
    {
        $this->ensureSuperAdmin();
        $this->open = true;
    }

    public function cancel(): void
    {
        $this->reset();
        $this->resetErrorBag();
    }

    public function resetData(DataResetService $service): void
    {
        $this->ensureSuperAdmin();

        // Limit password guessing from a signed-in session left unattended.
        $key = 'reset-data:' . auth()->id();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'password' => 'Too many attempts. Try again in ' . RateLimiter::availableIn($key) . ' seconds.',
            ]);
        }
        RateLimiter::hit($key, 60);

        $this->validate([
            'password' => 'required|current_password',
            'confirmation' => 'required|in:RESET',
        ], [
            'password.current_password' => 'That is not your password.',
            'confirmation.in' => 'Type RESET in capital letters.',
        ]);

        $service->reset();
        RateLimiter::clear($key);

        app(ActivityLogService::class)->log(
            action: 'deleted',
            description: 'Reset all business data',
            subject: auth()->user(),
        );

        $this->cancel();
        $this->dispatch('toast', message: 'All business data has been reset.');
    }

    private function ensureSuperAdmin(): void
    {
        abort_unless(auth()->user()?->hasRole('Super Admin'), 403);
    }

    public function render()
    {
        return view('livewire.settings.reset-data');
    }
}
