<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eedc_live_quiz_rooms', function (Blueprint $table): void {
            $table->id();
            $table->uuid('code')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('capacity');
            $table->unsignedTinyInteger('seconds');
            $table->json('run');
            $table->json('players');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamps();
            $table->index(['user_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eedc_live_quiz_rooms');
    }
};
