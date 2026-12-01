<?php

namespace Tests\Feature;

use App\Models\LearningProgress;
use App\Models\Role;

class ProgressAndPrivacyTest extends InklusiaTestCase
{
    public function test_teacher_records_progress_and_parent_sees_it(): void
    {
        [$parent, $teacher, $student] = $this->family();

        $this->actingAs($teacher)->post(route('teacher.notes.store', $student), [
            'subject' => 'Literasi', 'title' => 'Membaca kalimat', 'note' => 'Sudah lancar.',
            'achievement_level' => 3, 'observed_on' => now()->toDateString(),
            'visible_to_parent' => '1', 'visible_to_student' => '0',
        ])->assertRedirect(route('teacher.students.show', $student));

        $this->actingAs($parent)->get(route('parent.children.progress', $student))->assertOk()->assertSee('Membaca kalimat');
        $this->actingAs($parent)->getJson("/api/students/{$student->id}/progress")
            ->assertOk()->assertJsonCount(1, 'data.notes');
    }

    public function test_unrelated_users_cannot_view_progress(): void
    {
        [, , $student] = $this->family();
        $otherParent = $this->makeUser(Role::PARENT);
        $otherTeacher = $this->makeUser(Role::TEACHER);

        $this->actingAs($otherParent)->getJson("/api/students/{$student->id}/progress")->assertForbidden();
        $this->actingAs($otherParent)->get(route('parent.children.progress', $student))->assertForbidden();
        $this->actingAs($otherTeacher)->get(route('teacher.students.show', $student))->assertForbidden();
        $this->actingAs($otherTeacher)->post(route('teacher.notes.store', $student), [])->assertForbidden();
    }

    public function test_teacher_sees_preferences_only_with_parent_consent(): void
    {
        [, $teacher, $student] = $this->family();
        $student->update(['share_preferences_with_teacher' => false, 'communication_preferences' => 'Rahasia preferensi']);

        $this->actingAs($teacher)->get(route('teacher.students.show', $student))
            ->assertOk()->assertDontSee('Rahasia preferensi');

        $student->update(['share_preferences_with_teacher' => true]);
        $this->actingAs($teacher)->get(route('teacher.students.show', $student))->assertSee('Rahasia preferensi');
    }

    public function test_student_progress_respects_consent(): void
    {
        [, $teacher, $student] = $this->family();
        $account = $this->makeUser(Role::STUDENT);
        $student->update(['user_id' => $account->id, 'share_progress_with_student' => false]);
        LearningProgress::create([
            'student_profile_id' => $student->id, 'teacher_id' => $teacher->id, 'subject' => 'A', 'title' => 'Catatan Rahasia',
            'note' => 'x', 'achievement_level' => 2, 'observed_on' => now(), 'visible_to_student' => true,
        ]);

        $this->actingAs($account)->get(route('student.progress'))->assertOk()->assertDontSee('Catatan Rahasia');
        $student->update(['share_progress_with_student' => true]);
        $account->refresh(); // muat ulang relasi seperti pada request baru
        $this->actingAs($account)->get(route('student.progress'))->assertSee('Catatan Rahasia');
    }

    public function test_accessibility_preferences_are_saved_to_account(): void
    {
        $user = $this->makeUser(Role::PARENT);

        $this->actingAs($user)->putJson(route('profile.accessibility'), [
            'font_scale' => 130, 'high_contrast' => true, 'text_spacing' => 'wide',
            'readable_font' => true, 'underline_links' => false, 'reduce_motion' => true,
        ])->assertOk();

        $this->assertDatabaseHas('accessibility_preferences', ['user_id' => $user->id, 'font_scale' => 130, 'high_contrast' => 1]);
        $this->actingAs($user)->get(route('parent.dashboard'))->assertSee('a11y-contrast', false);

        $this->actingAs($user)->putJson(route('profile.accessibility'), ['font_scale' => 999, 'text_spacing' => 'x'])
            ->assertStatus(422);
    }
}
