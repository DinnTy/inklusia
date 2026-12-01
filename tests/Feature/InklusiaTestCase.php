<?php

namespace Tests\Feature;

use App\Models\Competency;
use App\Models\LearningMaterial;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\Role;
use App\Models\StudentProfile;
use App\Models\StudentTeacherAssignment;
use App\Models\User;
use Database\Seeders\AchievementSeeder;
use Database\Seeders\LearningFormatSeeder;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class InklusiaTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, LearningFormatSeeder::class, ReferenceDataSeeder::class, SiteContentSeeder::class, AchievementSeeder::class]);
        $this->withoutVite();
    }

    protected function makeUser(string $role, array $attributes = []): User
    {
        return User::factory()->role($role)->create($attributes);
    }

    /** Membuat orang tua + anak + guru yang ditugaskan. */
    protected function family(): array
    {
        $parent = $this->makeUser(Role::PARENT);
        $teacher = $this->makeUser(Role::TEACHER);
        $student = StudentProfile::factory()->create(['parent_id' => $parent->id]);
        StudentTeacherAssignment::create(['student_profile_id' => $student->id, 'teacher_id' => $teacher->id, 'is_active' => true]);

        return [$parent, $teacher, $student];
    }

    protected function assignedMaterial(User $teacher, StudentProfile $student): LearningMaterial
    {
        $material = LearningMaterial::factory()->create(['author_id' => $teacher->id, 'visibility' => 'assigned']);
        $material->students()->attach($student->id);

        return $material;
    }

    /** Orang tua + anak dengan akun login siswa + guru yang ditugaskan. */
    protected function studentFamily(): array
    {
        [$parent, $teacher, $student] = $this->family();
        $account = $this->makeUser(Role::STUDENT);
        $student->update(['user_id' => $account->id]);
        $account->refresh();

        return [$parent, $teacher, $student, $account];
    }

    protected function competency(array $attributes = []): Competency
    {
        return Competency::create($attributes + ['name' => 'Penjumlahan', 'subject' => 'Matematika', 'education_level' => 'sd']);
    }

    /**
     * Kuis pilihan ganda sederhana. Opsi benar selalu berlabel "Benar-{n}".
     */
    protected function quiz(User $author, array $attributes = [], int $questions = 2, ?StudentProfile $assignTo = null): Quiz
    {
        $quiz = Quiz::create($attributes + [
            'author_id' => $author->id, 'title' => 'Latihan Uji', 'type' => 'quiz', 'education_level' => 'sd',
            'difficulty_level' => 1, 'visibility' => $assignTo ? 'assigned' : 'public', 'is_published' => true,
            'passing_score' => 70, 'show_hints' => true,
        ]);
        if ($assignTo) {
            $quiz->students()->attach($assignTo->id);
        }
        for ($i = 1; $i <= $questions; $i++) {
            $q = $quiz->questions()->create([
                'type' => 'multiple_choice', 'prompt' => "Soal nomor {$i}?", 'hint' => "Petunjuk {$i}",
                'explanation' => "Penjelasan {$i}", 'position' => $i,
            ]);
            $q->options()->create(['label' => "Benar-{$i}", 'is_correct' => true, 'position' => 1]);
            $q->options()->create(['label' => "Salah-{$i}", 'is_correct' => false, 'position' => 2]);
        }

        return $quiz;
    }

    protected function correctOption(QuizQuestion $q): int
    {
        return $q->options()->where('is_correct', true)->value('id');
    }

    protected function wrongOption(QuizQuestion $q): int
    {
        return $q->options()->where('is_correct', false)->value('id');
    }
}
