<?php

namespace Tests\Feature;

use App\Models\Consultation;
use App\Models\LearningMaterial;
use App\Models\LearningNeed;
use App\Models\Role;
use App\Notifications\ConsultationScheduled;
use Illuminate\Support\Facades\Notification;

class ScheduleAndGroupingTest extends InklusiaTestCase
{
    public function test_materials_can_be_grouped_by_learning_need(): void
    {
        [$parent, $teacher, $student] = $this->family();
        $visual = LearningNeed::where('slug', 'dukungan-visual-gambar-diagram')->firstOrFail();
        $audio = LearningNeed::where('slug', 'dukungan-audio')->firstOrFail();

        $m1 = LearningMaterial::factory()->public()->create(['author_id' => $teacher->id, 'title' => 'Materi Uji Visual']);
        $m1->learningNeeds()->attach($visual->id);
        $m2 = LearningMaterial::factory()->public()->create(['author_id' => $teacher->id, 'title' => 'Materi Uji Audio']);
        $m2->learningNeeds()->attach($audio->id);

        $this->actingAs($parent)->get(route('learning.index', ['need' => $visual->id]))
            ->assertOk()->assertSee('Materi Uji Visual')->assertDontSee('Materi Uji Audio');

        $this->actingAs($parent)->getJson('/api/materials?need='.$audio->id)
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Materi Uji Audio');
    }

    public function test_teacher_saves_material_with_learning_needs(): void
    {
        [, $teacher, $student] = $this->family();
        $need = LearningNeed::first();

        $this->actingAs($teacher)->post(route('teacher.materials.store'), [
            'title' => 'Materi Uji Kebutuhan', 'subject' => 'IPA', 'education_level' => 'sd', 'content' => 'Isi',
            'visibility' => 'assigned', 'students' => [$student->id], 'learning_needs' => [$need->id], 'is_published' => '1',
        ])->assertRedirect();

        $material = LearningMaterial::where('title', 'Materi Uji Kebutuhan')->firstOrFail();
        $this->assertTrue($material->learningNeeds->contains($need));
        $this->assertDatabaseHas('student_enrollments', ['learning_material_id' => $material->id, 'student_profile_id' => $student->id]);
    }

    public function test_teacher_schedules_consultation_and_parent_is_notified(): void
    {
        Notification::fake();
        [$parent, $teacher, $student] = $this->family();
        $consultation = Consultation::factory()->create([
            'parent_id' => $parent->id, 'teacher_id' => $teacher->id, 'student_profile_id' => $student->id,
        ]);

        $this->actingAs($teacher)->patch(route('teacher.consultations.schedule', $consultation), [
            'scheduled_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'meeting_mode' => 'online',
            'meeting_location' => 'https://meet.jit.si/inklusia-uji',
        ])->assertRedirect();

        $consultation->refresh();
        $this->assertNotNull($consultation->scheduled_at);
        $this->assertSame('active', $consultation->status);
        Notification::assertSentTo($parent, ConsultationScheduled::class);

        $this->actingAs($teacher)->get(route('teacher.consultations.agenda'))->assertOk()->assertSee($consultation->subject);
        $this->actingAs($parent)->get(route('parent.consultations.show', $consultation))->assertOk()->assertSee('meet.jit.si', false);
    }

    public function test_schedule_requires_location_for_face_to_face_and_only_teacher_can_schedule(): void
    {
        [$parent, $teacher, $student] = $this->family();
        $consultation = Consultation::factory()->create([
            'parent_id' => $parent->id, 'teacher_id' => $teacher->id, 'student_profile_id' => $student->id,
        ]);

        $this->actingAs($teacher)->patch(route('teacher.consultations.schedule', $consultation), [
            'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'), 'meeting_mode' => 'offline',
        ])->assertSessionHasErrors('meeting_location');

        $otherTeacher = $this->makeUser(Role::TEACHER);
        $this->actingAs($otherTeacher)->patch(route('teacher.consultations.schedule', $consultation), [
            'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'), 'meeting_mode' => 'chat',
        ])->assertForbidden();
    }

    public function test_parent_can_propose_new_time(): void
    {
        Notification::fake();
        [$parent, $teacher, $student] = $this->family();
        $consultation = Consultation::factory()->create([
            'parent_id' => $parent->id, 'teacher_id' => $teacher->id, 'student_profile_id' => $student->id,
        ]);

        $this->actingAs($parent)->patch(route('parent.consultations.propose', $consultation), [
            'preferred_at' => now()->addDays(5)->format('Y-m-d\TH:i'),
        ])->assertRedirect();

        $this->assertNotNull($consultation->fresh()->preferred_at);
        Notification::assertSentTo($teacher, ConsultationScheduled::class);
    }
}
