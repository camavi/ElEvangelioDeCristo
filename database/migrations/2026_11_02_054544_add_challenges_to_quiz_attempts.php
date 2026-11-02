<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('eedc_quiz_attempts', function (Blueprint $table): void {
            $table->json('question_snapshot')->nullable();
            $table->json('challenge_opponent')->nullable();
            $table->uuid('challenge_uuid')->nullable()->unique();
            $table->string('challenge_name', 60)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('eedc_quiz_attempts', function (Blueprint $table): void {
            $table->dropUnique(['challenge_uuid']);
            $table->dropColumn(['question_snapshot', 'challenge_opponent', 'challenge_uuid', 'challenge_name']);
        });
    }
};
