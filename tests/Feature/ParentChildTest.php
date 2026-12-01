<?php

namespace Tests\Feature;

use App\Models\LearningNeed;
use App\Models\Role;
use App\Models\StudentProfile;
use App\Models\User;

class ParentChildTest extends InklusiaTestCase
{
    public function test_parent_creates_child_profile_with_student_account(): void
    {
        $parent = $this->makeUser(Role::PARENT);
        $need = LearningNeed::first();

        $this->actingAs($parent)->post(route('parent.children.store'), [
            'full_name' => 'Anak Uji', 'education_level' => 'sd', 'grade' => 'Kelas 2',
            'learning_needs' => [$need->id], 'share_preferences_with_teacher' => '1',
            'consent' => '1', 'create_account' => '1', 'account_email' => 'anak@uji.test',
            'account_password' => 'Rahasia123', 'account_password_confirmation' => 'Rahasia123',
        ])->assertRedirect();

        $child = StudentProfile::where('full_name', 'Anak Uji')->firstOrFail();
        $this->assertSame($parent->id, $child->parent_id);
        $this->assertTrue($child->learningNeeds->contains($need));
        $this->assertTrue(User::where('email', 'anak@uji.test')->firstOrFail()->isStudent());
        $this->assertNotNull($child->consent_given_at);
    }

    public function test_consent_is_required(): void
    {
        $parent = $this->makeUser(Role::PARENT);

        $this->actingAs($parent)->post(route('parent.children.store'), [
            'full_name' => 'Anak Uji', 'education_level' => 'sd',
        ])->assertSessionHasErrors('consent');
    }

    public function test_parent_cannot_edit_other_child(): void
    {
        $parent = $this->makeUser(Role::PARENT);
        $other = StudentProfile::factory()->create();

        $this->actingAs($parent)->get(route('parent.children.edit', $other))->assertForbidden();
        $this->actingAs($parent)->delete(route('parent.children.destroy', $other))->assertForbidden();
    }

    public function test_deleting_child_removes_related_data(): void
    {
        [$parent, $teacher, $student] = $this->family();
        $this->assignedMaterial($teacher, $student);

        $this->actingAs($parent)->delete(route('parent.children.destroy', $student))->assertRedirect();

        $this->assertDatabaseMissing('student_profiles', ['id' => $student->id]);
        $this->assertDatabaseMissing('student_teacher_assignments', ['student_profile_id' => $student->id]);
        $this->assertDatabaseMissing('student_enrollments', ['student_profile_id' => $student->id]);
    }
}
