<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // خطوة = (مصدر × كلمة). كل خطوة Job مستقل، فتتوازى بعدد الـ workers
        // ونعرض تقدّم كل كلمة في شريط التقدّم.
        Schema::create('search_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('search_id')->constrained()->cascadeOnDelete();
            $table->enum('source', ['ads', 'tiktok']);
            $table->string('keyword', 100);
            $table->enum('status', ['pending', 'running', 'completed', 'failed', 'skipped', 'cancelled'])->default('pending');
            $table->unsignedTinyInteger('progress')->default(0);
            $table->unsignedInteger('items_count')->default(0);
            $table->string('error', 500)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['search_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_steps');
    }
};
