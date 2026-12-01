<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConsultationController;
use App\Http\Controllers\Api\MaterialController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ReferenceController;
use App\Http\Controllers\Api\StudentProgressController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API INKLUSIA (prefix /api, nama route "api.*")
|--------------------------------------------------------------------------
| Autentikasi: Bearer token Sanctum (POST /api/login) atau cookie sesi
| untuk permintaan dari frontend Blade (EnsureFrontendRequestsAreStateful).
*/
Route::name('api.')->group(function () {
    // Rate limit 'api' (60/menit) sudah diterapkan oleh grup middleware 'api' di app/Http/Kernel.php.
    // Publik
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login');
    Route::get('references', ReferenceController::class)->name('references');

    // Terautentikasi
    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('user', [AuthController::class, 'me'])->name('user');
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('materials', [MaterialController::class, 'index'])->name('materials.index');
        Route::get('materials/{material}', [MaterialController::class, 'show'])->name('materials.show');
        Route::middleware('role:teacher,admin')->group(function () {
            Route::post('materials', [MaterialController::class, 'store'])->name('materials.store');
            Route::put('materials/{material}', [MaterialController::class, 'update'])->name('materials.update');
            Route::delete('materials/{material}', [MaterialController::class, 'destroy'])->name('materials.destroy');
        });

        Route::get('students/{student}/progress', StudentProgressController::class)->name('students.progress');

        Route::get('consultations', [ConsultationController::class, 'index'])->name('consultations.index');
        Route::post('consultations', [ConsultationController::class, 'store'])->name('consultations.store');
        Route::get('consultations/{consultation}', [ConsultationController::class, 'show'])->name('consultations.show');
        Route::post('consultations/{consultation}/messages', [ConsultationController::class, 'message'])->name('consultations.messages');

        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
    });
});
