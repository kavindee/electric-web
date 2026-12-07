<?php

namespace App\Listeners;

use App\Services\ActivityLogService;
use Illuminate\Auth\Events\Logout;

class LogUserLogout
{
    public function handle(Logout $event): void
    {
        if (! $event->user) {
            return; // session already cleared in some edge cases
        }

        app(ActivityLogService::class)->log(
            action: 'logout',
            description: "{$event->user->name} logged out",
            subject: $event->user,
            user: $event->user,
        );
    }
}