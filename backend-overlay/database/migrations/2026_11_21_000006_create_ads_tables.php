<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // جدول مشترك بين كل المستخدمين: نفس الإعلان لا يُخزَّن مرتين
        Schema::create('ads', function (Blueprint $table) {
            $table->id();
            $table->string('platform', 20)->default('meta');
            $table->string('external_id', 100);                  // ad_archive_id
            $table->string('page_id', 100)->nullable()->index();
            $table->string('page_name')->nullable();
            $table->text('page_avatar_url')->nullable();
            $table->text('page_url')->nullable();
            $table->string('page_category')->nullable();
            $table->longText('ad_text')->nullable();
            $table->text('title')->nullable();
            $table->string('display_format', 50)->nullable();
            $table->enum('media_type', ['image', 'video', 'none'])->default('none');
            $table->json('media')->nullable();                   // [{type,src,poster}]
            $table->text('thumbnail_url')->nullable();
            $table->string('cta_text', 100)->nullable();
            $table->text('landing_url')->nullable();
            $table->text('ad_url')->nullable();                  // رابط الإعلان في مكتبة ميتا
            $table->json('publisher_platforms')->nullable();     // ["FACEBOOK","INSTAGRAM"]
            $table->boolean('is_active')->default(true);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->json('extra')->nullable();                   // spend, reach, impressions, categories
            $table->timestamp('fetched_at')->nullable();
            $table->timestamps();

            $table->unique(['platform', 'external_id']);
            $table->index(['is_active', 'started_at']);
        });

        Schema::create('search_ads', function (Blueprint $table) {
            $table->id();                                        // يُستعمل كمؤشّر (cursor) للنتائج الحيّة
            $table->foreignId('search_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ad_id')->constrained()->cascadeOnDelete();
            $table->string('matched_keyword', 100)->nullable();
            $table->unsignedInteger('rank')->default(0);

            $table->unique(['search_id', 'ad_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_ads');
        Schema::dropIfExists('ads');
    }
};
