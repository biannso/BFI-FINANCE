<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    /** @param array<string, mixed>|null $changes */
    public function record(User $user, string $action, ?Model $subject = null, ?array $changes = null): void
    {
        ActivityLog::create([
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_role' => $user->role,
            'action' => $action,
            'entity_type' => $subject ? class_basename($subject) : null,
            'entity_id' => $subject?->getKey(),
            'changes' => $changes,
        ]);
    }
}
