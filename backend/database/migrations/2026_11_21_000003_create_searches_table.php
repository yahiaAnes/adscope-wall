<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('searches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('guest_trial_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('type', ['keywords', 'image'])->default('keywords');
            $table->string('query_text', 500)->nullable();
            $table->json('keywords');                           // الكلمات النهائية المستعملة
            $table->json('sources');                            // ["ads","tiktok"]
            $table->json('filters')->nullable();
            $table->char('country', 2)->default('DZ');
            $table->enum('status', ['pending', 'running', 'completed', 'failed', 'cancelled'])->default('pending');
            $table->text('error_message')->nullable();
            $table->unsignedInteger('ads_count')->default(0);
            $table->unsignedInteger('videos_count')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index('status');
        });

        Schema::table('guest_trials', function (Blueprint $table) {
            $table->foreign('search_id')->references('id')->on('searches')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('guest_trials', function (Blueprint $table) {
            $table->dropForeign(['search_id']);
        });
        Schema::dropIfExists('searches');
    }
};
