<?php

namespace Tests\Feature;

use App\Models\CompetencyMastery;
use App\Models\LearningFormat;
use App\Models\LearningMaterial;
use App\Models\LearningNeed;
use App\Models\MaterialFormat;
use App\Models\StudentMaterialProgress;
use App\Services\Learning\RecommendationService;

class AdaptiveLearningTest extends InklusiaTestCase
{
    private function withFormat(LearningMaterial $m, string $code): LearningMaterial
    {
        MaterialFormat::create(['learning_material_id' => $m->id, 'learning_format_id' => LearningFormat::idFor($code), 'transcript' => 'x']);

        return $m;
    }

    public function test_student_saves_ranked_learning_style(): void
    {
        [, , $student, $account] = $this->studentFamily();
        $audio = LearningFormat::idFor('audio');
        $video = LearningFormat::idFor('video');

        $this->actingAs($account)->get(route('student.learning-style.edit'))->assertOk()->assertSee('Interaktif');
        $this->actingAs($account)->put(route('student.learning-style.update'), [
            'format_rank' => [$video => 2, $audio => 1], 'prefers_simplified_text' => 1, 'learning_pace' => 'relaxed',
        ])->assertRedirect();

        $student->refresh();
        $this->assertSame(['audio', 'video'], $student->rankedFormatCodes());
        $this->assertSame($audio, $student->preferred_format_id, 'Kolom lama tetap diisi untuk kompatibilitas.');
        $this->assertTrue($student->prefers_simplified_text);
        $this->assertSame('relaxed', $student->learning_pace);
    }

    public function test_recommendations_follow_preferences_and_explain_why(): void
    {
        [, $teacher, $student] = $this->family();
        $student->formatPreferences()->create(['learning_format_id' => LearningFormat::idFor('audio'), 'rank' => 1]);
        $need = LearningNeed::firstOrFail();
        $student->learningNeeds()->attach($need->id);

        $textOnly = $this->withFormat(LearningMaterial::factory()->public()->create(['author_id' => $teacher->id, 'title' => 'Teks Saja']), 'text');
        $audio = $this->withFormat(LearningMaterial::factory()->public()->create(['author_id' => $teacher->id, 'title' => 'Ada Audio']), 'audio');
        $audio->learningNeeds()->attach($need->id);

        $service = app(RecommendationService::class);
        $first = $service->score($student);
        $second = $service->score($student);

        $this->assertSame('Ada Audio', $first->first()['item']->title);
        $this->assertSame($first->map(fn ($c) => $c['item']->id)->all(), $second->map(fn ($c) => $c['item']->id)->all(), 'Rekomendasi harus deterministik.');
        $this->assertStringContainsString('audio', implode(' ', $first->first()['reasons']));

        $recs = $service->refresh($student);
        $this->assertNotEmpty($recs->first()->reasons);
        $this->assertDatabaseHas('learning_recommendations', ['student_profile_id' => $student->id, 'recommendable_id' => $audio->id]);
    }

    public function test_weak_competency_and_difficulty_steer_recommendations(): void
    {
        [, $teacher, $student] = $this->family();
        $weak = $this->competency(['name' => 'Pecahan']);
        $strong = $this->competency(['name' => 'Perkalian']);
        CompetencyMastery::create(['student_profile_id' => $student->id, 'competency_id' => $weak->id, 'mastery' => 35, 'evidence_count' => 3]);
        CompetencyMastery::create(['student_profile_id' => $student->id, 'competency_id' => $strong->id, 'mastery' => 90, 'evidence_count' => 3]);

        $weakBasic = LearningMaterial::factory()->public()->create(['author_id' => $teacher->id, 'title' => 'Pecahan Dasar', 'difficulty_level' => 1]);
        $weakBasic->competencies()->attach($weak->id);
        $strongBasic = LearningMaterial::factory()->public()->create(['author_id' => $teacher->id, 'title' => 'Perkalian Dasar', 'difficulty_level' => 1]);
        $strongBasic->competencies()->attach($strong->id);
        $strongAdvanced = LearningMaterial::factory()->public()->create(['author_id' => $teacher->id, 'title' => 'Perkalian Lanjutan', 'difficulty_level' => 3]);
        $strongAdvanced->competencies()->attach($strong->id);

        $titles = app(RecommendationService::class)->score($student)->map(fn ($c) => $c['item']->title)->values()->all();

        $this->assertSame('Pecahan Dasar', $titles[0], 'Kompetensi yang masih dilatih diprioritaskan.');
        $advanced = array_search('Perkalian Lanjutan', $titles, true);
        $basic = array_search('Perkalian Dasar', $titles, true);
        $this->assertNotFalse($advanced, 'Siswa yang sudah menguasai dinaikkan ke tingkat berikutnya.');
        $this->assertTrue($basic === false || $advanced < $basic, 'Materi dasar untuk kompetensi yang sudah dikuasai berada di bawah materi lanjutan.');
    }

    public function test_completed_material_moves_down_unless_competency_still_weak(): void
    {
        [, $teacher, $student] = $this->family();
        $done = LearningMaterial::factory()->public()->create(['author_id' => $teacher->id, 'title' => 'Sudah Tuntas']);
        LearningMaterial::factory()->public()->create(['author_id' => $teacher->id, 'title' => 'Belum Dibuka']);
        StudentMaterialProgress::create(['student_profile_id' => $student->id, 'learning_material_id' => $done->id, 'status' => 'completed', 'times_completed' => 1]);

        $titles = app(RecommendationService::class)->score($student)->map(fn ($c) => $c['item']->title)->all();
        $this->assertNotContains('Sudah Tuntas', $titles);
    }

    public function test_student_opens_completes_material_and_tracks_time(): void
    {
        [, $teacher, $student, $account] = $this->studentFamily();
        $material = $this->assignedMaterial($teacher, $student);
        $material->update(['simplified_content' => 'Versi mudah: air mendidih pada 100 derajat.', 'steps' => [['title' => 'Satu', 'body' => 'Langkah pertama']]]);

        $this->actingAs($account)->get(route('learning.show', [$material, 'mode' => 'simple']))->assertOk()
            ->assertSee('Versi bahasa sederhana')->assertSee('Versi mudah')->assertSee('Tanya Inko');
        $this->actingAs($account)->get(route('learning.show', [$material, 'mode' => 'steps']))->assertOk()->assertSee('Langkah pertama');
        $this->assertDatabaseHas('student_material_progress', ['student_profile_id' => $student->id, 'status' => 'in_progress']);

        // Heartbeat dibatasi 60 detik per panggilan.
        StudentMaterialProgress::query()->update(['last_seen_at' => now()->subMinute()]);
        $this->actingAs($account)->postJson(route('learning.heartbeat', $material), ['seconds' => 500])->assertOk()->assertJson(['seconds' => 60]);

        $this->actingAs($account)->post(route('learning.complete', $material))->assertRedirect()->assertSessionHas('success');
        $this->actingAs($account)->post(route('learning.complete', $material));
        $progress = StudentMaterialProgress::firstOrFail();
        $this->assertSame('completed', $progress->status);
        $this->assertSame(2, $progress->times_completed);
        // 10 (selesai pertama) + 3 (mengulang) + 5 (lencana "Langkah Pertama").
        $this->assertSame(18, $student->totalPoints());
        $this->assertTrue($student->achievements()->where('code', 'first_material')->exists());
    }

    public function test_parent_and_teacher_cannot_mark_material_complete(): void
    {
        [$parent, $teacher, $student] = $this->family();
        $material = $this->assignedMaterial($teacher, $student);
        $this->actingAs($parent)->post(route('learning.complete', $material))->assertForbidden();
        $this->actingAs($teacher)->postJson(route('learning.heartbeat', $material), ['seconds' => 30])->assertJson(['tracked' => false]);
    }

    public function test_student_pages_render(): void
    {
        [, $teacher, $student, $account] = $this->studentFamily();
        $this->assignedMaterial($teacher, $student);
        $this->quiz($teacher, [], 1, $student);

        foreach (['student.dashboard', 'student.recommendations.index', 'student.practice.index', 'student.goals',
            'student.achievements', 'student.assistant', 'student.progress', 'student.learning-style.edit'] as $route) {
            $this->actingAs($account)->get(route($route))->assertOk();
        }
        $this->actingAs($account)->get(route('student.dashboard'))->assertSee('Kenapa ini untukmu?');
    }
}
