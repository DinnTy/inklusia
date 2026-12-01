<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     * Ditulis eksplisit agar tidak bergantung pada auto-discovery.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        \App\Models\LearningMaterial::class => \App\Policies\LearningMaterialPolicy::class,
        \App\Models\StudentProfile::class => \App\Policies\StudentProfilePolicy::class,
        \App\Models\Consultation::class => \App\Policies\ConsultationPolicy::class,
        \App\Models\LearningActivity::class => \App\Policies\LearningActivityPolicy::class,
        \App\Models\LearningSubmission::class => \App\Policies\LearningSubmissionPolicy::class,
        \App\Models\Quiz::class => \App\Policies\QuizPolicy::class,
        \App\Models\QuizAttempt::class => \App\Policies\QuizAttemptPolicy::class,
        \App\Models\LearningGoal::class => \App\Policies\LearningGoalPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();
    }
}
