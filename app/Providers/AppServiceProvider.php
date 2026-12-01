<?php

namespace App\Providers;

use App\Models\AccessibilityPreference;
use App\Models\Consultation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Memakai migration personal_access_tokens milik INKLUSIA (database/migrations).
        Sanctum::ignoreMigrations();
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
        Carbon::setLocale(config('app.locale', 'id'));

        // Preferensi aksesibilitas & penghitung notifikasi tersedia di semua layout.
        View::composer(['layouts.app', 'layouts.guest'], function ($view) {
            $user = Auth::user();
            $settings = AccessibilityPreference::settingsFor($user);
            $view->with('a11y', $settings)
                ->with('a11yClasses', AccessibilityPreference::htmlClasses($settings))
                ->with('unreadNotifications', $user ? $user->unreadNotifications()->count() : 0);
        });

        View::composer('layouts.partials.sidebar', function ($view) {
            $user = Auth::user();
            $openConsultations = 0;
            if ($user && ($user->isParent() || $user->isTeacher())) {
                $column = $user->isParent() ? 'parent_id' : 'teacher_id';
                $openConsultations = Consultation::where($column, $user->id)->where('status', '!=', 'closed')->count();
            }
            $view->with('openConsultations', $openConsultations);
        });
    }
}
