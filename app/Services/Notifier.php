<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\User;

class Notifier
{
    /**
     * Stores an in-app notification. The browser shows it (bell + toast + sound) according to the
     * user's own preferences.
     */
    public static function push(?User $user, string $title, string $body = '', ?string $url = null, string $type = 'system'): void
    {
        if (! $user) return;
        if ($type === 'appointment' && ! $user->notify_appointments) return;
        if ($type === 'task' && ! $user->notify_tasks) return;

        AppNotification::create(['user_id' => $user->id, 'type' => $type, 'title' => $title, 'body' => $body, 'url' => $url]);
    }
}
