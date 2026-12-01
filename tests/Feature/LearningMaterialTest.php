<?php

namespace Tests\Feature;

use App\Models\LearningMaterial;
use App\Models\Role;
use App\Models\StudentProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class LearningMaterialTest extends InklusiaTestCase
{
    public function test_teacher_creates_material_with_text_and_pdf(): void
    {
        Storage::fake('local');
        [, $teacher, $student] = $this->family();

        $this->actingAs($teacher)->post(route('teacher.materials.store'), [
            'title' => 'Materi Uji Pecahan',
            'subject' => 'Matematika',
            'education_level' => 'sd',
            'content' => 'Pecahan adalah bagian dari keseluruhan.',
            'visibility' => 'assigned',
            'is_published' => '1',
            'students' => [$student->id],
            'pdf_file' => UploadedFile::fake()->create('pecahan.pdf', 120, 'application/pdf'),
        ])->assertRedirect();

        $material = LearningMaterial::where('title', 'Materi Uji Pecahan')->firstOrFail();
        $this->assertCount(2, $material->formats);
        $pdf = $material->formatFor('pdf');
        Storage::disk('local')->assertExists($pdf->file_path);

        $this->actingAs($teacher)->get(route('learning.file', [$material, $pdf]))->assertOk();
    }

    public function test_teacher_cannot_assign_material_to_unassigned_student(): void
    {
        [, $teacher] = $this->family();
        $other = StudentProfile::factory()->create();

        $this->actingAs($teacher)->post(route('teacher.materials.store'), [
            'title' => 'Materi X', 'subject' => 'IPA', 'education_level' => 'sd', 'content' => 'Isi',
            'visibility' => 'assigned', 'students' => [$other->id],
        ])->assertSessionHasErrors('students.0');
    }

    public function test_assigned_material_is_only_visible_to_related_users(): void
    {
        [$parent, $teacher, $student] = $this->family();
        $material = $this->assignedMaterial($teacher, $student);
        $outsider = $this->makeUser(Role::PARENT);

        $this->actingAs($parent)->get(route('learning.show', $material))->assertOk();
        $this->actingAs($outsider)->get(route('learning.show', $material))->assertForbidden();
        $this->actingAs($outsider)->getJson('/api/materials')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_student_access_is_logged(): void
    {
        [, $teacher, $student] = $this->family();
        $account = $this->makeUser(Role::STUDENT);
        $student->update(['user_id' => $account->id]);
        $material = $this->assignedMaterial($teacher, $student);
        $material->formats()->create(['learning_format_id' => \App\Models\LearningFormat::idFor('text')]);

        $this->actingAs($account)->get(route('learning.show', $material))->assertOk();
        $this->assertDatabaseHas('material_access_logs', ['student_profile_id' => $student->id, 'learning_material_id' => $material->id]);
    }

    public function test_upload_rejects_wrong_file_type(): void
    {
        [, $teacher, $student] = $this->family();

        $this->actingAs($teacher)->post(route('teacher.materials.store'), [
            'title' => 'Materi Y', 'subject' => 'IPA', 'education_level' => 'sd',
            'visibility' => 'assigned', 'students' => [$student->id],
            'pdf_file' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'),
        ])->assertSessionHasErrors('pdf_file');
    }
}
