<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * سجل تكلفة Apify: صفّ واحد لكل تشغيل Actor (مصدر × كلمة).
     * التكلفة الفعلية تُقرأ من Apify نفسها (usageTotalUsd) عند انتهاء التشغيل،
     * وتُقارَن بتقديرنا المحسوب من الأسعار المضبوطة في config/adscope.php.
     */
    public function up(): void
    {
        Schema::create('apify_usage_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('search_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('search_step_id')->nullable()->constrained()->nullOnDelete();

            // meta | tiktok
            $table->string('actor', 40);
            $table->string('actor_id', 120)->nullable();   // igolaizola~facebook-ad-library-scraper
            $table->string('run_id', 80)->nullable();
            $table->string('dataset_id', 80)->nullable();
            $table->string('keyword', 100)->nullable();

            $table->string('status', 20)->nullable();      // SUCCEEDED | FAILED | ...
            $table->unsignedInteger('results')->default(0); // عدد النتائج المُسلَّمة (dataset items)

            // التكلفة الفعلية كما أعادتها Apify (USD). null إن تعذّر جلبها.
            $table->decimal('actual_cost_usd', 12, 8)->nullable();
            // تقديرنا من الأسعار في الإعدادات، يُحسب دائمًا كاحتياط.
            $table->decimal('estimated_cost_usd', 12, 8)->default(0);

            $table->timestamp('recorded_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'recorded_at']);
            $table->index(['search_id']);
            $table->index(['actor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apify_usage_events');
    }
};
