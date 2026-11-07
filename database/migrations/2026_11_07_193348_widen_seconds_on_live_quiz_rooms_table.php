<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('eedc_live_quiz_rooms', function (Blueprint $table): void {
            $table->unsignedSmallInteger('seconds')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('eedc_live_quiz_rooms', function (Blueprint $table): void {
            $table->unsignedTinyInteger('seconds')->change();
        });
    }
};
