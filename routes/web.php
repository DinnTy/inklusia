<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CompetencyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GoalController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LearningLibraryController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Parent as ParentArea;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Student;
use App\Http\Controllers\Teacher;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Publik
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::view('/accessibility', 'pages.accessibility')
    ->name('accessibility');

Route::view('/privacy', 'pages.privacy')
    ->name('privacy');

/*
|--------------------------------------------------------------------------
| Autentikasi (tamu)
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])
        ->name('register');

    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware('throttle:10,1');

    Route::get('/login', [LoginController::class, 'create'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'store']);

    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])
        ->name('password.request');

    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])
        ->name('password.reset');

    Route::post('/reset-password', [PasswordResetController::class, 'reset'])
        ->name('password.store');
});

/*
|--------------------------------------------------------------------------
| Pengguna terautentikasi (semua role)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'active'])->group(function () {

    Route::post('/logout', [LoginController::class, 'destroy'])
        ->name('logout');

    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])
        ->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    // Preferensi aksesibilitas.
    Route::put('/profile/accessibility', [ProfileController::class, 'accessibility'])
        ->name('profile.accessibility');

    Route::middleware('verified.optional')->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Dashboard dan profil
        |--------------------------------------------------------------------------
        */

        Route::get('/dashboard', DashboardController::class)
            ->name('dashboard');

        Route::get('/profile', [ProfileController::class, 'edit'])
            ->name('profile.edit');

        Route::put('/profile', [ProfileController::class, 'update'])
            ->name('profile.update');

        Route::put('/profile/password', [ProfileController::class, 'password'])
            ->name('profile.password');

        /*
        |--------------------------------------------------------------------------
        | Notifikasi
        |--------------------------------------------------------------------------
        */

        Route::get('/notifications', [NotificationController::class, 'index'])
            ->name('notifications.index');

        Route::get('/notifications/{id}', [NotificationController::class, 'open'])
            ->name('notifications.open');

        Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])
            ->name('notifications.read-all');

        /*
        |--------------------------------------------------------------------------
        | Smart Learning
        |--------------------------------------------------------------------------
        */

        Route::get('/learning', [LearningLibraryController::class, 'index'])
            ->name('learning.index');

        Route::get('/learning/{material:slug}', [LearningLibraryController::class, 'show'])
            ->name('learning.show');

        // File format materi umum.
        Route::get('/learning/files/{material}/{format}', [LearningLibraryController::class, 'file'])
            ->name('learning.file');

        // File video dan subtitle bahasa isyarat BISINDO/SIBI.
        Route::get(
            '/learning/sign-videos/{material}/{signLanguageVideo}',
            [LearningLibraryController::class, 'signLanguageFile']
        )->name('learning.sign-video');

        Route::post('/learning/{material:slug}/complete', [LearningLibraryController::class, 'complete'])
            ->name('learning.complete');

        Route::post('/learning/{material:slug}/heartbeat', [LearningLibraryController::class, 'heartbeat'])
            ->middleware('throttle:30,1')
            ->name('learning.heartbeat');

        /*
        |--------------------------------------------------------------------------
        | Target belajar
        |--------------------------------------------------------------------------
        */

        Route::post('/students/{student}/goals', [GoalController::class, 'store'])
            ->name('goals.store');

        Route::patch('/goals/{goal}', [GoalController::class, 'update'])
            ->name('goals.update');

        Route::delete('/goals/{goal}', [GoalController::class, 'destroy'])
            ->name('goals.destroy');

        /*
        |--------------------------------------------------------------------------
        | Guru & Admin — kompetensi dan latihan interaktif
        |--------------------------------------------------------------------------
        */

        Route::middleware('role:teacher,admin')->group(function () {

            Route::get('competencies', [CompetencyController::class, 'index'])
                ->name('competencies.index');

            Route::post('competencies', [CompetencyController::class, 'store'])
                ->name('competencies.store');

            Route::put('competencies/{competency}', [CompetencyController::class, 'update'])
                ->name('competencies.update');

            Route::delete('competencies/{competency}', [CompetencyController::class, 'destroy'])
                ->name('competencies.destroy');

            Route::resource('quizzes', Teacher\QuizController::class);

            Route::get('quizzes/{quiz}/results', [Teacher\QuizController::class, 'results'])
                ->name('quizzes.results');

            Route::resource('quizzes.questions', Teacher\QuizQuestionController::class)
                ->except(['index', 'show']);

            Route::patch(
                'quizzes/{quiz}/questions/{question}/move/{direction}',
                [Teacher\QuizQuestionController::class, 'move']
            )
                ->whereIn('direction', ['up', 'down'])
                ->name('quizzes.questions.move');
        });

        Route::get('/submissions/{submission}/file', [Teacher\SubmissionController::class, 'file'])
            ->name('submissions.file');

        /*
        |--------------------------------------------------------------------------
        | Admin
        |--------------------------------------------------------------------------
        */

        Route::prefix('admin')
            ->name('admin.')
            ->middleware('role:admin')
            ->group(function () {

                Route::get('/', Admin\DashboardController::class)
                    ->name('dashboard');

                Route::resource('users', Admin\UserController::class)
                    ->except('show');

                Route::resource('schools', Admin\SchoolController::class)
                    ->except('show');

                foreach ([
                    'categories' => Admin\LearningCategoryController::class,
                    'learning-needs' => Admin\LearningNeedController::class,
                ] as $uri => $controller) {

                    Route::get($uri, [$controller, 'index'])
                        ->name("{$uri}.index");

                    Route::post($uri, [$controller, 'store'])
                        ->name("{$uri}.store");

                    Route::get("{$uri}/{item}/edit", [$controller, 'edit'])
                        ->name("{$uri}.edit");

                    Route::put("{$uri}/{item}", [$controller, 'update'])
                        ->name("{$uri}.update");

                    Route::delete("{$uri}/{item}", [$controller, 'destroy'])
                        ->name("{$uri}.destroy");
                }

                Route::resource('materials', Admin\MaterialController::class)
                    ->except('show');

                Route::patch('materials/{material}/publish', [Admin\MaterialController::class, 'togglePublish'])
                    ->name('materials.publish');

                Route::get('assignments', [Admin\AssignmentController::class, 'index'])
                    ->name('assignments.index');

                Route::post('assignments', [Admin\AssignmentController::class, 'store'])
                    ->name('assignments.store');

                Route::patch('assignments/{assignment}', [Admin\AssignmentController::class, 'toggle'])
                    ->name('assignments.toggle');

                Route::delete('assignments/{assignment}', [Admin\AssignmentController::class, 'destroy'])
                    ->name('assignments.destroy');

                Route::get('contents', [Admin\SiteContentController::class, 'index'])
                    ->name('contents.index');

                Route::get('contents/{content}/edit', [Admin\SiteContentController::class, 'edit'])
                    ->name('contents.edit');

                Route::put('contents/{content}', [Admin\SiteContentController::class, 'update'])
                    ->name('contents.update');

                Route::get('logs', [Admin\ActivityLogController::class, 'index'])
                    ->name('logs.index');
            });

        /*
        |--------------------------------------------------------------------------
        | Guru
        |--------------------------------------------------------------------------
        */

        Route::prefix('teacher')
            ->name('teacher.')
            ->middleware('role:teacher')
            ->group(function () {

                Route::get('/', Teacher\DashboardController::class)
                    ->name('dashboard');

                Route::get('insight', Teacher\InsightController::class)
                    ->name('insight');

                Route::get('students', [Teacher\StudentController::class, 'index'])
                    ->name('students.index');

                Route::get('students/{student}', [Teacher\StudentController::class, 'show'])
                    ->name('students.show');

                Route::get('students/{student}/notes/create', [Teacher\ProgressNoteController::class, 'create'])
                    ->name('notes.create');

                Route::post('students/{student}/notes', [Teacher\ProgressNoteController::class, 'store'])
                    ->name('notes.store');

                Route::get('students/{student}/notes/{note}/edit', [Teacher\ProgressNoteController::class, 'edit'])
                    ->name('notes.edit');

                Route::put('students/{student}/notes/{note}', [Teacher\ProgressNoteController::class, 'update'])
                    ->name('notes.update');

                Route::delete('students/{student}/notes/{note}', [Teacher\ProgressNoteController::class, 'destroy'])
                    ->name('notes.destroy');

                Route::resource('materials', Teacher\MaterialController::class)
                    ->except('show');

                Route::resource('activities', Teacher\ActivityController::class);

                Route::get('submissions', [Teacher\SubmissionController::class, 'index'])
                    ->name('submissions.index');

                Route::get('submissions/{submission}/review', [Teacher\SubmissionController::class, 'edit'])
                    ->name('submissions.edit');

                Route::put('submissions/{submission}', [Teacher\SubmissionController::class, 'update'])
                    ->name('submissions.update');

                Route::get('consultations', [Teacher\ConsultationController::class, 'index'])
                    ->name('consultations.index');

                Route::get('consultations/agenda', [Teacher\ConsultationController::class, 'agenda'])
                    ->name('consultations.agenda');

                Route::patch('consultations/{consultation}/schedule', [Teacher\ConsultationController::class, 'schedule'])
                    ->name('consultations.schedule');

                Route::get('consultations/{consultation}', [Teacher\ConsultationController::class, 'show'])
                    ->name('consultations.show');

                Route::post('consultations/{consultation}/messages', [Teacher\ConsultationController::class, 'reply'])
                    ->name('consultations.reply');

                Route::patch('consultations/{consultation}/status', [Teacher\ConsultationController::class, 'status'])
                    ->name('consultations.status');
            });

        /*
        |--------------------------------------------------------------------------
        | Orang Tua
        |--------------------------------------------------------------------------
        */

        Route::prefix('parent')
            ->name('parent.')
            ->middleware('role:parent')
            ->group(function () {

                Route::get('/', ParentArea\DashboardController::class)
                    ->name('dashboard');

                Route::resource('children', ParentArea\ChildController::class)
                    ->parameters(['children' => 'child']);

                Route::get('children/{child}/progress', ParentArea\ChildProgressController::class)
                    ->name('children.progress');

                Route::get('children/{child}/report', ParentArea\ChildReportController::class)
                    ->name('children.report');

                Route::get('teachers', [ParentArea\TeacherController::class, 'index'])
                    ->name('teachers.index');

                Route::get('consultations', [ParentArea\ConsultationController::class, 'index'])
                    ->name('consultations.index');

                Route::get('consultations/create', [ParentArea\ConsultationController::class, 'create'])
                    ->name('consultations.create');

                Route::post('consultations', [ParentArea\ConsultationController::class, 'store'])
                    ->name('consultations.store');

                Route::get('consultations/{consultation}', [ParentArea\ConsultationController::class, 'show'])
                    ->name('consultations.show');

                Route::post('consultations/{consultation}/messages', [ParentArea\ConsultationController::class, 'reply'])
                    ->name('consultations.reply');

                Route::patch('consultations/{consultation}/status', [ParentArea\ConsultationController::class, 'status'])
                    ->name('consultations.status');

                Route::patch('consultations/{consultation}/propose', [ParentArea\ConsultationController::class, 'propose'])
                    ->name('consultations.propose');
            });

        /*
        |--------------------------------------------------------------------------
        | Siswa
        |--------------------------------------------------------------------------
        */

        Route::prefix('student')
            ->name('student.')
            ->middleware('role:student')
            ->group(function () {

                Route::get('/', Student\DashboardController::class)
                    ->name('dashboard');

                Route::get('activities', [Student\ActivityController::class, 'index'])
                    ->name('activities.index');

                Route::get('activities/{activity}', [Student\ActivityController::class, 'show'])
                    ->name('activities.show');

                Route::post('activities/{activity}/submit', [Student\ActivityController::class, 'submit'])
                    ->name('activities.submit');

                Route::get('history', Student\HistoryController::class)
                    ->name('history');

                Route::get('progress', Student\ProgressController::class)
                    ->name('progress');

                // Adaptive Smart Learning.
                Route::get('for-you', [Student\RecommendationController::class, 'index'])
                    ->name('recommendations.index');

                Route::post('for-you/refresh', [Student\RecommendationController::class, 'refresh'])
                    ->name('recommendations.refresh');

                Route::patch('for-you/{recommendation}/dismiss', [Student\RecommendationController::class, 'dismiss'])
                    ->name('recommendations.dismiss');

                Route::get('learning-style', [Student\LearningStyleController::class, 'edit'])
                    ->name('learning-style.edit');

                Route::put('learning-style', [Student\LearningStyleController::class, 'update'])
                    ->name('learning-style.update');

                // Interactive Learning.
                Route::get('practice', [Student\PracticeController::class, 'index'])
                    ->name('practice.index');

                Route::get('practice/{quiz}', [Student\PracticeController::class, 'show'])
                    ->name('practice.show');

                Route::post('practice/{quiz}/start', [Student\PracticeController::class, 'start'])
                    ->name('practice.start');

                Route::get('attempts/{attempt}', [Student\PracticeController::class, 'play'])
                    ->name('attempts.play');

                Route::post('attempts/{attempt}/answer', [Student\PracticeController::class, 'answer'])
                    ->name('attempts.answer');

                Route::post('attempts/{attempt}/hint/{question}', [Student\PracticeController::class, 'hint'])
                    ->name('attempts.hint');

                Route::post('attempts/{attempt}/finish', [Student\PracticeController::class, 'finish'])
                    ->name('attempts.finish');

                Route::get('attempts/{attempt}/result', [Student\PracticeController::class, 'result'])
                    ->name('attempts.result');

                Route::get('goals', Student\GoalController::class)
                    ->name('goals');

                Route::get('path', Student\PathController::class)
                    ->name('path');

                Route::get('today', Student\SessionController::class)
                    ->name('today');

                Route::get('achievements', Student\AchievementController::class)
                    ->name('achievements');

                // AI Learning Assistant.
                Route::get('assistant', [AssistantController::class, 'index'])
                    ->name('assistant');

                Route::post('assistant/messages', [AssistantController::class, 'message'])
                    ->name('assistant.message');
            });
    });
});
