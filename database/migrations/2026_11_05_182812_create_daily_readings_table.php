<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eedc_daily_readings', function (Blueprint $table): void {
            $table->id();
            $table->char('month_day', 5)->unique();
            $table->string('theme', 100);
            $table->string('title', 150);
            $table->text('verse_text');
            $table->string('reference', 180);
            $table->string('translation', 100);
            $table->text('reflection');
            $table->text('takeaway');
            $table->string('status', 20)->default('draft')->index();
            $table->char('content_hash', 64);
            $table->char('approved_hash', 64)->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('edited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('source')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eedc_daily_readings');
    }
};
