<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bible_questions', function (Blueprint $table): void {
            $table->id();
            $table->string('ref', 80)->unique();
            $table->string('qtype', 20);
            $table->string('difficulty', 20)->index();
            $table->string('category', 80);
            $table->string('testament', 2);
            $table->string('verses');
            $table->string('explanation_key')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('review_status', 20)->default('approved')->index();
            $table->boolean('is_true')->nullable();
            $table->json('accepted_answers')->nullable();
            $table->json('tags')->nullable();
            $table->timestamps();
        });
        Schema::create('bible_question_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bible_question_id')->constrained()->cascadeOnDelete();
            $table->string('lang', 5);
            $table->string('title');
            $table->text('prompt');
            $table->text('answer_text')->nullable();
            $table->text('message')->nullable();
            $table->text('hint')->nullable();
            $table->timestamps();
            $table->unique(['bible_question_id', 'lang'], 'bible_question_language_unique');
        });
        Schema::create('bible_question_options', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bible_question_id')->constrained()->cascadeOnDelete();
            $table->string('option_key', 10);
            $table->boolean('is_correct');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->json('translations');
            $table->timestamps();
            $table->unique(['bible_question_id', 'option_key'], 'bible_question_option_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bible_question_options');
        Schema::dropIfExists('bible_question_translations');
        Schema::dropIfExists('bible_questions');
    }
};
