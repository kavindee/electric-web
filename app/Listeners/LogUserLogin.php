<?php

namespace App\Listeners;

use App\Services\ActivityLogService;
use Illuminate\Auth\Events\Login;

class LogUserLogin
{
    public function handle(Login $event): void
    {
        app(ActivityLogService::class)->log(
            action: 'login',
            description: "{$event->user->name} logged in",
            subject: $event->user,
            user: $event->user,
        );
    }
}