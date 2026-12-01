<?php

namespace App\Services;

use App\Models\LearningFormat;
use App\Models\LearningMaterial;
use App\Models\MaterialFormat;
use App\Models\SignLanguageVideo;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MaterialService
{
    public const FILE_FIELDS = [
        'pdf' => 'pdf_file',
        'image' => 'image_file',
        'audio' => 'audio_file',
        'video' => 'video_file',
    ];

    private const SIGN_LANGUAGES = [
        'bisindo' => 'BISINDO',
        'sibi' => 'SIBI',
    ];

    public function save(
        array $data,
        User $author,
        ?LearningMaterial $material = null
    ): LearningMaterial {
        $stored = [];

        try {
            return DB::transaction(function () use (
                $data,
                $author,
                $material,
                &$stored
            ) {
                $attributes = Arr::only($data, [
                    'learning_category_id',
                    'title',
                    'subject',
                    'education_level',
                    'description',
                    'content',
                    'visibility',
                    'is_published',
                    'simplified_content',
                    'difficulty_level',
                    'estimated_minutes',
                ]);

                if (array_key_exists('steps', $data)) {
                    $steps = collect((array) $data['steps'])
                        ->map(fn ($s) => [
                            'title' => trim((string) ($s['title'] ?? '')),
                            'body' => trim((string) ($s['body'] ?? '')),
                        ])
                        ->filter(fn ($s) => $s['body'] !== '')
                        ->values()
                        ->all();

                    $attributes['steps'] = $steps ?: null;
                }

                $attributes['is_published'] = (bool) ($data['is_published'] ?? false);

                if ($material) {
                    $material->update($attributes);
                } else {
                    $material = LearningMaterial::create(
                        $attributes + ['author_id' => $author->id]
                    );
                }

                $material->learningNeeds()->sync(
                    $data['learning_needs'] ?? []
                );

                if (array_key_exists('competencies', $data)) {
                    $material->competencies()->sync(
                        $data['competencies'] ?? []
                    );
                }

                if (array_key_exists('students', $data)) {
                    $material->students()->sync(
                        $data['students'] ?? []
                    );
                }

                // Hapus format yang dipilih.
                foreach ((array) ($data['remove_formats'] ?? []) as $code) {
                    $this->removeFormat($material, $code);
                }

                $this->syncTextFormat($material);

                // Simpan format file umum.
                foreach (self::FILE_FIELDS as $code => $field) {
                    $file = $data[$field] ?? null;

                    if ($file instanceof UploadedFile) {
                        $stored[] = $this->storeFileFormat(
                            $material,
                            $code,
                            $file,
                            $data
                        );
                    } elseif (
                        $format = $material->formats()
                            ->whereHas(
                                'format',
                                fn ($q) => $q->where('code', $code)
                            )
                            ->first()
                    ) {
                        $format->update(array_filter([
                            'alt_text' => $code === 'image'
                                ? ($data['image_alt'] ?? $format->alt_text)
                                : $format->alt_text,

                            'transcript' => in_array(
                                $code,
                                ['audio', 'video'],
                                true
                            )
                                ? ($data[$code.'_transcript'] ?? $format->transcript)
                                : $format->transcript,
                        ], fn ($v) => $v !== null));
                    }
                }

                // Video umum berupa tautan.
                if (
                    ! empty($data['video_url'])
                    && empty($data['video_file'])
                ) {
                    $format = $this->upsertFormat($material, 'video');

                    $this->deleteFiles($format);

                    $format->update([
                        'external_url' => $data['video_url'],
                        'file_path' => null,
                        'original_name' => null,
                        'mime_type' => null,
                        'file_size' => null,
                        'transcript' => $data['video_transcript']
                            ?? $format->transcript,
                    ]);
                }

                // Subtitle video umum.
                if (($data['caption_file'] ?? null) instanceof UploadedFile) {
                    $format = $this->upsertFormat($material, 'video');

                    if ($format->caption_path) {
                        Storage::disk('local')->delete(
                            $format->caption_path
                        );
                    }

                    $path = $data['caption_file']->storeAs(
                        'materials/'.$material->id,
                        'caption-'.uniqid().'.vtt',
                        'local'
                    );

                    $stored[] = $path;

                    $format->update(['caption_path' => $path]);
                }

                // Simpan video BISINDO dan SIBI.
                $this->syncSignLanguageVideos(
                    $material,
                    $data,
                    $stored
                );

                return $material->fresh([
                    'formats',
                    'students',
                    'category',
                    'learningNeeds',
                    'competencies',
                    'signLanguageVideos',
                ]);
            });
        } catch (\Throwable $e) {
            // Bersihkan file baru jika transaksi gagal.
            Storage::disk('local')->delete(
                array_filter($stored)
            );

            throw $e;
        }
    }

    /**
     * Menyimpan video bahasa isyarat secara terpisah.
     */
    private function syncSignLanguageVideos(
        LearningMaterial $material,
        array $data,
        array &$stored
    ): void {
        $videos = $data['sign_videos'] ?? [];

        foreach (self::SIGN_LANGUAGES as $language => $label) {
            $input = $videos[$language] ?? [];

            if (! is_array($input)) {
                continue;
            }

            $file = $input['file'] ?? null;
            $caption = $input['caption'] ?? null;
            $url = trim((string) ($input['url'] ?? ''));
            $transcript = $input['transcript'] ?? null;

            $hasInput = $file instanceof UploadedFile
                || $caption instanceof UploadedFile
                || $url !== ''
                || $transcript !== null;

            if (! $hasInput) {
                continue;
            }

            $video = SignLanguageVideo::firstOrNew([
                'learning_material_id' => $material->id,
                'language_type' => $language,
            ]);

            $video->title = $input['title']
                ?? $video->title
                ?? 'Video '.$label;

            $video->is_active = true;

            if ($file instanceof UploadedFile) {
                if ($video->video_path) {
                    Storage::disk('local')->delete(
                        $video->video_path
                    );
                }

                $path = $file->store(
                    'materials/'.$material->id.'/sign-language',
                    'local'
                );

                $stored[] = $path;

                $video->video_path = $path;
                $video->external_url = null;
            } elseif ($url !== '') {
                if ($video->video_path) {
                    Storage::disk('local')->delete(
                        $video->video_path
                    );
                }

                $video->video_path = null;
                $video->external_url = $url;
            }

            if ($caption instanceof UploadedFile) {
                if ($video->caption_path) {
                    Storage::disk('local')->delete(
                        $video->caption_path
                    );
                }

                $captionPath = $caption->storeAs(
                    'materials/'.$material->id.'/sign-language',
                    $language.'-caption-'.uniqid().'.vtt',
                    'local'
                );

                $stored[] = $captionPath;

                $video->caption_path = $captionPath;
            }

            if ($transcript !== null) {
                $video->transcript = $transcript;
            }

            $video->save();
        }
    }

    public function delete(LearningMaterial $material): void
    {
        DB::transaction(function () use ($material) {
            Storage::disk('local')->deleteDirectory(
                'materials/'.$material->id
            );

            $material->delete();
        });
    }

    private function syncTextFormat(LearningMaterial $material): void
    {
        if (filled($material->content)) {
            $this->upsertFormat($material, 'text');
        } else {
            $this->removeFormat($material, 'text');
        }
    }

    private function storeFileFormat(
        LearningMaterial $material,
        string $code,
        UploadedFile $file,
        array $data
    ): string {
        $format = $this->upsertFormat($material, $code);

        $this->deleteFiles($format, keepCaption: true);

        $path = $file->store(
            'materials/'.$material->id,
            'local'
        );

        $format->update([
            'file_path' => $path,
            'original_name' => mb_substr(
                $file->getClientOriginalName(),
                0,
                250
            ),
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'external_url' => null,
            'alt_text' => $code === 'image'
                ? ($data['image_alt'] ?? null)
                : $format->alt_text,
            'transcript' => in_array(
                $code,
                ['audio', 'video'],
                true
            )
                ? ($data[$code.'_transcript'] ?? $format->transcript)
                : null,
        ]);

        return $path;
    }

    private function upsertFormat(
        LearningMaterial $material,
        string $code
    ): MaterialFormat {
        return MaterialFormat::firstOrCreate([
            'learning_material_id' => $material->id,
            'learning_format_id' => LearningFormat::idFor($code),
        ]);
    }

    private function removeFormat(
        LearningMaterial $material,
        string $code
    ): void {
        $format = MaterialFormat::where(
            'learning_material_id',
            $material->id
        )
            ->where(
                'learning_format_id',
                LearningFormat::idFor($code)
            )
            ->first();

        if ($format) {
            $this->deleteFiles($format);
            $format->delete();
        }
    }

    private function deleteFiles(
        MaterialFormat $format,
        bool $keepCaption = false
    ): void {
        $paths = array_filter([
            $format->file_path,
            $keepCaption ? null : $format->caption_path,
        ]);

        if ($paths) {
            Storage::disk('local')->delete($paths);
        }
    }
}
