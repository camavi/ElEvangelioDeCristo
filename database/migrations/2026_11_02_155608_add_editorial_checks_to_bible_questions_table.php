<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bible_questions', function (Blueprint $table): void {
            $table->char('editorial_content_hash', 64)->nullable()->index();
            $table->char('editorial_checked_hash', 64)->nullable();
            $table->timestamp('editorial_checked_at')->nullable();
            $table->foreignId('editorial_checked_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bible_questions', function (Blueprint $table): void {
            $table->dropForeign(['editorial_checked_by']);
            $table->dropIndex(['editorial_content_hash']);
            $table->dropColumn(['editorial_content_hash', 'editorial_checked_hash', 'editorial_checked_at', 'editorial_checked_by']);
        });
    }
};
