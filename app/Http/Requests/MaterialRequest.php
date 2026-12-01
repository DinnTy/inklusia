<?php

namespace App\Http\Requests;

use App\Support\EducationLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('teacher', 'admin') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_published' => $this->boolean('is_published'),
            'difficulty_level' => $this->input('difficulty_level') ?: 1,
            'competencies' => $this->input('competencies', []),
        ]);

        if ($this->user()?->isAdmin()) {
            $this->merge([
                'visibility' => 'public',
                'students' => [],
            ]);
        }
    }

    public function rules(): array
    {
        $limits = config('inklusia.upload_limits');
        $user = $this->user();

        $allowedStudents = $user && $user->isTeacher()
            ? $user->relatedStudentIds()
            : [];

        return [
            'title' => ['required', 'string', 'max:180'],
            'subject' => ['required', 'string', 'max:100'],
            'education_level' => [
                'required',
                Rule::in(EducationLevel::materialKeys()),
            ],
            'learning_category_id' => [
                'nullable',
                'integer',
                'exists:learning_categories,id',
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'content' => ['nullable', 'string', 'max:60000'],
            'visibility' => ['required', Rule::in(['public', 'assigned'])],
            'is_published' => ['boolean'],

            'learning_needs' => ['nullable', 'array'],
            'learning_needs.*' => [
                'integer',
                'exists:learning_needs,id',
            ],

            'competencies' => ['nullable', 'array'],
            'competencies.*' => [
                'integer',
                'exists:competencies,id',
            ],

            'simplified_content' => ['nullable', 'string', 'max:30000'],

            'steps' => ['nullable', 'array', 'max:12'],
            'steps.*.title' => ['nullable', 'string', 'max:150'],
            'steps.*.body' => ['nullable', 'string', 'max:3000'],

            'difficulty_level' => [
                'nullable',
                'integer',
                Rule::in(array_keys(EducationLevel::DIFFICULTY)),
            ],
            'estimated_minutes' => [
                'nullable',
                'integer',
                'between:1,240',
            ],

            'students' => ['nullable', 'array'],
            'students.*' => [
                'integer',
                Rule::in($allowedStudents),
            ],

            // Format PDF, gambar, audio, dan video umum.
            'pdf_file' => [
                'nullable',
                'file',
                'mimes:pdf',
                'mimetypes:application/pdf',
                'max:'.$limits['pdf'],
            ],

            'image_file' => [
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:'.$limits['image'],
            ],

            'image_alt' => [
                'nullable',
                'required_with:image_file',
                'string',
                'max:255',
            ],

            'audio_file' => [
                'nullable',
                'file',
                'mimes:mp3,wav,ogg,m4a',
                'max:'.$limits['audio'],
            ],

            'audio_transcript' => [
                'nullable',
                'string',
                'max:20000',
            ],

            'video_file' => [
                'nullable',
                'file',
                'mimes:mp4,webm',
                'mimetypes:video/mp4,video/webm',
                'max:'.$limits['video'],
            ],

            'video_url' => [
                'nullable',
                'url',
                'starts_with:http://,https://',
                'max:255',
            ],

            'video_transcript' => [
                'nullable',
                'string',
                'max:20000',
            ],

            'caption_file' => [
                'nullable',
                'file',
                'mimetypes:text/vtt,text/plain',
                'max:'.$limits['caption'],
                function (string $attribute, $value, \Closure $fail) {
                    if (
                        $value &&
                        strtolower($value->getClientOriginalExtension()) !== 'vtt'
                    ) {
                        $fail('File caption harus berekstensi .vtt (WebVTT).');
                    }
                },
            ],

            // Video bahasa isyarat BISINDO dan SIBI.
            'sign_videos' => ['nullable', 'array'],

            'sign_videos.bisindo' => ['nullable', 'array'],
            'sign_videos.sibi' => ['nullable', 'array'],

            'sign_videos.*.title' => [
                'nullable',
                'string',
                'max:180',
            ],

            'sign_videos.*.file' => [
                'nullable',
                'file',
                'mimes:mp4,webm',
                'mimetypes:video/mp4,video/webm',
                'max:'.$limits['video'],
            ],

            'sign_videos.*.url' => [
                'nullable',
                'url',
                'starts_with:http://,https://',
                'max:255',
            ],

            'sign_videos.*.caption' => [
                'nullable',
                'file',
                'mimetypes:text/vtt,text/plain',
                'max:'.$limits['caption'],
                function (string $attribute, $value, \Closure $fail) {
                    if (
                        $value &&
                        strtolower($value->getClientOriginalExtension()) !== 'vtt'
                    ) {
                        $fail('Subtitle bahasa isyarat harus berekstensi .vtt (WebVTT).');
                    }
                },
            ],

            'sign_videos.*.transcript' => [
                'nullable',
                'string',
                'max:20000',
            ],

            'remove_formats' => ['nullable', 'array'],
            'remove_formats.*' => [
                Rule::in(['pdf', 'image', 'audio', 'video']),
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $hasContent = filled($this->input('content'))
                || filled($this->input('simplified_content'));

            $hasFile = collect([
                'pdf_file',
                'image_file',
                'audio_file',
                'video_file',
            ])->contains(fn ($field) => $this->hasFile($field));

            $hasUrl = filled($this->input('video_url'));

            $hasSignVideo = false;

            foreach (['bisindo', 'sibi'] as $language) {
                $file = $this->file("sign_videos.{$language}.file");
                $url = $this->input("sign_videos.{$language}.url");

                if ($file || filled($url)) {
                    $hasSignVideo = true;
                }

                // Satu bahasa hanya boleh menggunakan file atau URL.
                if ($file && filled($url)) {
                    $validator->errors()->add(
                        "sign_videos.{$language}.url",
                        'Gunakan file video atau tautan video, jangan keduanya sekaligus.'
                    );
                }
            }

            $existing = $this->route('material')?->formats()->count() ?? 0;

            $existingSignVideos = $this->route('material')
                ?->signLanguageVideos()
                ->count() ?? 0;

            if (
                ! $hasContent &&
                ! $hasFile &&
                ! $hasUrl &&
                ! $hasSignVideo &&
                $existing === 0 &&
                $existingSignVideos === 0
            ) {
                $validator->errors()->add(
                    'content',
                    'Isi minimal satu format materi: teks, PDF, gambar, audio, video, atau video bahasa isyarat.'
                );
            }

            if (
                $this->input('visibility') === 'assigned' &&
                empty($this->input('students')) &&
                $this->user()?->isTeacher()
            ) {
                $validator->errors()->add(
                    'students',
                    'Pilih minimal satu siswa untuk materi khusus, atau ubah menjadi materi publik.'
                );
            }
        });
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul',
            'subject' => 'mata pelajaran',
            'education_level' => 'jenjang',
            'learning_category_id' => 'kategori',
            'content' => 'materi teks',
            'visibility' => 'visibilitas',

            'pdf_file' => 'file PDF',
            'image_file' => 'gambar',
            'image_alt' => 'teks alternatif gambar',
            'audio_file' => 'file audio',
            'video_file' => 'file video',
            'video_url' => 'tautan video',
            'caption_file' => 'file caption (VTT)',

            'sign_videos.bisindo.title' => 'judul video BISINDO',
            'sign_videos.bisindo.file' => 'file video BISINDO',
            'sign_videos.bisindo.url' => 'tautan video BISINDO',
            'sign_videos.bisindo.caption' => 'subtitle BISINDO',
            'sign_videos.bisindo.transcript' => 'transkrip BISINDO',

            'sign_videos.sibi.title' => 'judul video SIBI',
            'sign_videos.sibi.file' => 'file video SIBI',
            'sign_videos.sibi.url' => 'tautan video SIBI',
            'sign_videos.sibi.caption' => 'subtitle SIBI',
            'sign_videos.sibi.transcript' => 'transkrip SIBI',

            'students' => 'siswa',
            'learning_needs' => 'kebutuhan dukungan',
            'simplified_content' => 'versi bahasa sederhana',
            'steps' => 'langkah belajar',
            'difficulty_level' => 'tingkat kesulitan',
            'estimated_minutes' => 'perkiraan durasi',
            'competencies' => 'kompetensi',
        ];
    }
}
