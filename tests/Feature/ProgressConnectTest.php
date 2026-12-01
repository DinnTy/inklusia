<?php

namespace Tests\Feature;

use App\Models\CompetencyMastery;
use App\Models\LearningFormat;
use App\Models\LearningGoal;
use App\Models\Role;
use App\Models\School;

class ProgressConnectTest extends InklusiaTestCase
{
    public function test_teacher_note_with_competency_updates_mastery_and_achieves_goal(): void
    {
        [$parent, $teacher, $student] = $this->family();
        $competency = $this->competency();

        $this->actingAs($parent)->post(route('goals.store', $student), [
            'title' => 'Lancar menjumlah', 'competency_id' => $competency->id, 'target_mastery' => 70,
        ])->assertRedirect();
        $goal = LearningGoal::firstOrFail();
        $this->assertSame('active', $goal->status);

        $this->actingAs($teacher)->post(route('teacher.notes.store', $student), [
            'subject' => 'Matematika', 'title' => 'Menjumlah dengan benda', 'note' => 'Mampu menjumlah sampai 20 dengan benda konkret.',
            'achievement_level' => 3, 'observed_on' => now()->toDateString(), 'visible_to_parent' => 1,
            'competency_id' => $competency->id, 'next_steps' => 'Latihan tanpa benda', 'home_support' => 'Hitung buah saat belanja',
        ])->assertRedirect();

        $this->assertSame(75, CompetencyMastery::where('student_profile_id', $student->id)->value('mastery'));
        // Satu catatan saja belum cukup untuk menyimpulkan target tercapai.
        $this->assertSame('active', $goal->fresh()->status);

        $this->actingAs($teacher)->post(route('teacher.notes.store', $student), [
            'subject' => 'Matematika', 'title' => 'Menjumlah tanpa benda', 'note' => 'Konsisten benar.',
            'achievement_level' => 3, 'observed_on' => now()->toDateString(), 'visible_to_parent' => 1,
            'competency_id' => $competency->id,
        ])->assertRedirect();
        $this->assertSame('achieved', $goal->fresh()->status);

        $this->actingAs($parent)->get(route('parent.children.progress', $student))->assertOk()
            ->assertSee('Hitung buah saat belanja')->assertSee('Penjumlahan')->assertSee('Dukungan belajar di rumah');
        $this->actingAs($parent)->get(route('parent.children.report', [$student, 'days' => 30]))->assertOk()
            ->assertSee('Laporan perkembangan belajar')->assertSee('Menjumlah dengan benda')->assertSee('75%');
        $this->actingAs($teacher)->get(route('teacher.students.show', $student))->assertOk()->assertSee('Perkembangan kompetensi');
    }

    public function test_reports_and_goals_are_private(): void
    {
        [$parent, $teacher, $student] = $this->family();
        [$otherParent, $otherTeacher] = $this->family();

        $this->actingAs($otherParent)->get(route('parent.children.progress', $student))->assertForbidden();
        $this->actingAs($otherParent)->get(route('parent.children.report', $student))->assertForbidden();
        $this->actingAs($otherTeacher)->post(route('goals.store', $student), ['title' => 'x'])->assertForbidden();

        $goal = LearningGoal::create(['student_profile_id' => $student->id, 'title' => 'Dari orang tua', 'created_by' => $parent->id]);
        $this->actingAs($otherTeacher)->patch(route('goals.update', $goal), ['status' => 'archived'])->assertForbidden();
        $this->actingAs($teacher)->patch(route('goals.update', $goal), ['status' => 'archived'])->assertRedirect();
        $this->assertSame('archived', $goal->fresh()->status);
    }

    public function test_student_manages_only_own_goals(): void
    {
        [$parent, , $student, $account] = $this->studentFamily();
        $this->actingAs($account)->post(route('goals.store', $student), ['title' => 'Membaca 1 buku'])->assertRedirect();
        $own = LearningGoal::where('created_by', $account->id)->firstOrFail();
        $this->actingAs($account)->patch(route('goals.update', $own), ['status' => 'achieved'])->assertRedirect();

        $fromParent = LearningGoal::create(['student_profile_id' => $student->id, 'title' => 'Target orang tua', 'created_by' => $parent->id]);
        $this->actingAs($account)->delete(route('goals.destroy', $fromParent))->assertForbidden();
        $this->actingAs($account)->get(route('student.goals'))->assertOk()->assertSee('Membaca 1 buku')->assertSee('Target orang tua');
    }

    public function test_parent_sets_learning_style_in_eduprofile(): void
    {
        [$parent, , $student] = $this->family();
        $this->actingAs($parent)->get(route('parent.children.edit', $student))->assertOk()->assertSee('Urutan format belajar');

        $this->actingAs($parent)->put(route('parent.children.update', $student), [
            'full_name' => $student->full_name, 'education_level' => 'sd',
            'format_rank' => [LearningFormat::idFor('interactive') => 1, LearningFormat::idFor('image') => 2],
            'prefers_step_by_step' => 1, 'learning_pace' => 'normal',
            'share_preferences_with_teacher' => 1, 'share_progress_with_student' => 1,
        ])->assertRedirect();

        $student->refresh();
        $this->assertSame(['interactive', 'image'], $student->rankedFormatCodes());
        $this->assertTrue($student->prefers_step_by_step);
    }

    public function test_competencies_are_managed_by_teachers_and_admin_only(): void
    {
        [$parent, $teacher] = $this->family();
        $other = $this->makeUser(Role::TEACHER);
        $admin = $this->makeUser(Role::ADMIN);

        $this->actingAs($teacher)->post(route('competencies.store'), ['name' => 'Membaca suku kata', 'subject' => 'Bahasa Indonesia', 'education_level' => 'sd'])->assertRedirect();
        $c = \App\Models\Competency::firstOrFail();
        $this->actingAs($other)->put(route('competencies.update', $c), ['name' => 'x', 'subject' => 'y', 'education_level' => 'sd'])->assertForbidden();
        $this->actingAs($admin)->put(route('competencies.update', $c), ['name' => 'Membaca suku kata terbuka', 'subject' => 'Bahasa Indonesia', 'education_level' => 'sd'])->assertRedirect();
        $this->actingAs($parent)->get(route('competencies.index'))->assertForbidden();
        $this->actingAs($teacher)->get(route('competencies.index'))->assertOk()->assertSee('Membaca suku kata terbuka');
    }

    public function test_school_map_is_removed_but_school_list_remains(): void
    {
        $admin = $this->makeUser(Role::ADMIN);
        $this->get('/schools')->assertNotFound();
        $this->getJson('/api/schools')->assertNotFound();

        $this->actingAs($admin)->post(route('admin.schools.store'), ['name' => 'SD Contoh', 'education_level' => 'sd', 'city' => 'Bogor', 'province' => 'Jawa Barat'])
            ->assertRedirect(route('admin.schools.index'));
        $school = School::firstOrFail();
        $this->assertNull($school->latitude);
        $this->actingAs($admin)->get(route('admin.schools.index'))->assertOk()->assertSee('SD Contoh')->assertDontSee('Verifikasi');
    }

    public function test_new_accessibility_preferences_are_saved(): void
    {
        $user = $this->makeUser(Role::PARENT);
        $this->actingAs($user)->putJson(route('profile.accessibility'), [
            'font_scale' => 115, 'text_spacing' => 'normal', 'dyslexia_mode' => true, 'reading_guide' => true, 'tts_rate' => 80,
        ])->assertOk();

        $this->assertDatabaseHas('accessibility_preferences', ['user_id' => $user->id, 'dyslexia_mode' => 1, 'reading_guide' => 1, 'tts_rate' => 80]);
        $this->actingAs($user)->get(route('parent.dashboard'))->assertSee('a11y-dyslexia', false)->assertSee('Penggaris baca');
        $this->actingAs($user)->putJson(route('profile.accessibility'), ['font_scale' => 100, 'text_spacing' => 'normal', 'tts_rate' => 400])->assertStatus(422);
    }

    public function test_teacher_and_admin_pages_render(): void
    {
        [, $teacher, $student] = $this->family();
        $admin = $this->makeUser(Role::ADMIN);
        $quiz = $this->quiz($teacher, [], 1, $student);

        foreach (['quizzes.index', 'quizzes.create', 'competencies.index', 'teacher.dashboard', 'teacher.materials.create'] as $r) {
            $this->actingAs($teacher)->get(route($r))->assertOk();
        }
        $this->actingAs($teacher)->get(route('quizzes.questions.create', $quiz))->assertOk();
        $this->actingAs($teacher)->get(route('quizzes.questions.edit', [$quiz, $quiz->questions->first()]))->assertOk();
        foreach (['admin.dashboard', 'quizzes.index', 'quizzes.create', 'competencies.index', 'admin.materials.create'] as $r) {
            $this->actingAs($admin)->get(route($r))->assertOk();
        }
    }
}
