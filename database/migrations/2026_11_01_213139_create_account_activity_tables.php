<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eedc_quiz_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('run_uuid')->unique();
            $table->string('difficulty', 20);
            $table->unsignedSmallInteger('question_count');
            $table->unsignedSmallInteger('score');
            $table->json('answers');
            $table->timestamp('started_at');
            $table->timestamp('completed_at');
            $table->timestamps();
            $table->index(['user_id', 'completed_at']);
        });
        Schema::create('eedc_saved_resources', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('resource_type', 16);
            $table->string('resource_key', 120);
            $table->timestamps();
            $table->unique(['user_id', 'resource_type', 'resource_key'], 'eedc_saved_resource_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eedc_saved_resources');
        Schema::dropIfExists('eedc_quiz_attempts');
    }
};
