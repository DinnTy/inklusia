<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Throwable;

final class ActivityLogger
{
    /**
     * Catat aktivitas sistem. Tidak pernah menggagalkan request utama.
     */
    public static function log(string $action, string $description, ?Model $subject = null, ?int $userId = null): void
    {
        try {
            ActivityLog::create([
                'user_id' => $userId ?? Auth::id(),
                'action' => $action,
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id' => $subject?->getKey(),
                'description' => mb_substr($description, 0, 255),
                'ip_address' => Request::ip(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
