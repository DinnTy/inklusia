<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use App\Models\LearningProgress;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $parent = $request->user();
        $children = $parent->children()
            ->with(['school:id,name,slug', 'preferredFormat', 'teachers:id,name'])
            ->withCount([
                'activities', 'submissions',
                'materialProgress as week_completed' => fn ($q) => $q->where('status', 'completed')->where('completed_at', '>=', now()->subDays(7)),
                'quizAttempts as week_attempts' => fn ($q) => $q->whereNotNull('finished_at')->where('finished_at', '>=', now()->subDays(7)),
            ])
            ->get();
        $childIds = $children->pluck('id');

        return view('parent.dashboard', [
            'children' => $children,
            'recentNotes' => LearningProgress::with(['student:id,full_name', 'teacher:id,name'])
                ->whereIn('student_profile_id', $childIds)->where('visible_to_parent', true)
                ->latest('observed_on')->take(5)->get(),
            'consultations' => Consultation::with(['teacher:id,name', 'student:id,full_name'])
                ->where('parent_id', $parent->id)->where('status', '!=', 'closed')
                ->latest('last_message_at')->take(5)->get(),
            'notifications' => $parent->unreadNotifications()->take(5)->get(),
        ]);
    }
}
