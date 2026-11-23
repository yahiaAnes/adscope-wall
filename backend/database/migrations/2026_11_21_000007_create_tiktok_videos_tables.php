<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tiktok_videos', function (Blueprint $table) {
            $table->id();
            $table->string('external_id', 100)->unique();
            $table->string('author_username')->nullable()->index();
            $table->text('description')->nullable();
            $table->text('cover_url')->nullable();
            $table->text('video_url');                           // الرابط الأصلي (للتضمين الرسمي فقط، لا نحمّل الفيديو)
            $table->unsignedBigInteger('play_count')->default(0);
            $table->unsignedBigInteger('like_count')->default(0);
            $table->unsignedBigInteger('comment_count')->default(0);
            $table->unsignedBigInteger('share_count')->default(0);
            $table->timestamp('posted_at')->nullable();
            $table->enum('oembed_status', ['ok', 'gone', 'unknown'])->nullable();
            $table->text('oembed_title')->nullable();
            $table->string('oembed_author')->nullable();
            $table->text('oembed_thumb')->nullable();
            $table->timestamp('oembed_checked_at')->nullable();
            $table->timestamp('fetched_at')->nullable();
            $table->timestamps();
        });

        Schema::create('search_tiktok_videos', function (Blueprint $table) {
            $table->id();                                        // cursor
            $table->foreignId('search_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tiktok_video_id')->constrained('tiktok_videos')->cascadeOnDelete();
            $table->string('matched_keyword', 100)->nullable();
            $table->unsignedInteger('rank')->default(0);

            $table->unique(['search_id', 'tiktok_video_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_tiktok_videos');
        Schema::dropIfExists('tiktok_videos');
    }
};
