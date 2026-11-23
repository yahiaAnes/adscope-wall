<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_trials', function (Blueprint $table) {
            $table->id();
            $table->char('ip_hash', 64)->unique();               // sha256(ip + APP_KEY): الحماية الذرية من السباق
            $table->char('cookie_token_hash', 64)->nullable()->index();
            $table->string('user_agent', 255)->nullable();
            $table->unsignedBigInteger('search_id')->nullable(); // FK تُضاف بعد إنشاء searches
            $table->foreignId('converted_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('used_at')->useCurrent();
            $table->timestamp('released_at')->nullable();        // تُحرَّر التجربة إن فشل البحث بسبب المزوّد
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_trials');
    }
};
