<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sign_language_videos', function (Blueprint $table) {
            $table->id();

            $table->foreignId('learning_material_id')
                ->constrained('learning_materials')
                ->cascadeOnDelete();

            $table->enum('language_type', ['bisindo', 'sibi']);

            $table->string('title', 180);
            $table->string('video_path')->nullable();
            $table->string('external_url')->nullable();
            $table->string('caption_path')->nullable();
            $table->text('transcript')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(
                ['learning_material_id', 'language_type'],
                'sign_video_material_language_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sign_language_videos');
    }
};
