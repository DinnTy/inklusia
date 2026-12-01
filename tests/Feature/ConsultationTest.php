<?php

namespace Tests\Feature;

use App\Models\Consultation;
use App\Models\Role;
use App\Notifications\ConsultationRequested;
use App\Notifications\NewConsultationMessage;
use Illuminate\Support\Facades\Notification;

class ConsultationTest extends InklusiaTestCase
{
    public function test_parent_and_assigned_teacher_can_exchange_messages(): void
    {
        Notification::fake();
        [$parent, $teacher, $student] = $this->family();

        $this->actingAs($parent)->post(route('parent.consultations.store'), [
            'student_profile_id' => $student->id,
            'teacher_id' => $teacher->id,
            'subject' => 'Strategi membaca',
            'message' => 'Bagaimana cara mendampingi anak membaca?',
        ])->assertRedirect();

        $consultation = Consultation::firstOrFail();
        Notification::assertSentTo($teacher, ConsultationRequested::class);

        $this->actingAs($teacher)->get(route('teacher.consultations.show', $consultation))->assertOk()->assertSee('mendampingi anak membaca');
        $this->actingAs($teacher)->post(route('teacher.consultations.reply', $consultation), ['body' => 'Baca bersama 15 menit setiap hari.'])
            ->assertRedirect();

        Notification::assertSentTo($parent, NewConsultationMessage::class);
        $this->assertSame('active', $consultation->fresh()->status);
        $this->assertSame(2, $consultation->messages()->count());
    }

    public function test_parent_cannot_consult_unassigned_teacher(): void
    {
        [$parent, , $student] = $this->family();
        $stranger = $this->makeUser(Role::TEACHER);

        $this->actingAs($parent)->post(route('parent.consultations.store'), [
            'student_profile_id' => $student->id,
            'teacher_id' => $stranger->id,
            'subject' => 'X',
            'message' => 'Y',
        ])->assertSessionHasErrors('teacher_id');
    }

    public function test_conversation_is_private(): void
    {
        [$parent, $teacher, $student] = $this->family();
        $consultation = Consultation::factory()->create([
            'parent_id' => $parent->id, 'teacher_id' => $teacher->id, 'student_profile_id' => $student->id,
        ]);

        $otherTeacher = $this->makeUser(Role::TEACHER);
        $otherParent = $this->makeUser(Role::PARENT);
        $admin = $this->makeUser(Role::ADMIN);

        $this->actingAs($otherTeacher)->get(route('teacher.consultations.show', $consultation))->assertForbidden();
        $this->actingAs($otherParent)->get(route('parent.consultations.show', $consultation))->assertForbidden();
        $this->actingAs($admin)->getJson("/api/consultations/{$consultation->id}")->assertForbidden();
    }
}
