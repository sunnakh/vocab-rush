<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();
            $table->ulid()->unique();
            $table->foreignId('user_id')->constrained();
            $table->string('title', 80);
            $table->text('description')->nullable();
            $table->string('mode')->default('strict');
            $table->unsignedTinyInteger('seconds_per_question')->default(5);
            $table->string('status')->default('draft');
            $table->boolean('is_listed')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('upvotes_count')->default(0);
            $table->unsignedInteger('runs_count')->default(0);
            $table->unsignedInteger('passes_count')->default(0);
            $table->unsignedInteger('reached_sum')->default(0);
            $table->timestamps();

            $table->index(['status', 'is_listed']);
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('prompt', 200)->default('');
            $table->json('options');
            $table->unsignedTinyInteger('correct_option_index')->nullable();
            $table->timestamps();
        });

        Schema::create('quiz_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('quiz_id')->constrained();
            $table->timestamps();

            $table->unique(['user_id', 'quiz_id']);
        });

        Schema::create('quiz_runs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->string('guest_token')->nullable()->index();
            $table->string('mode');
            $table->json('question_order');
            $table->json('option_orders')->nullable();
            $table->string('salt')->nullable();
            $table->unsignedSmallInteger('current_index')->default(0);
            $table->timestamp('current_issued_at', 3)->nullable();
            $table->string('status')->default('in_progress');
            $table->string('failure_reason')->nullable();
            $table->unsignedSmallInteger('reached')->default(0);
            $table->timestamp('started_at', 3);
            $table->timestamp('finished_at', 3)->nullable();
            $table->timestamps(3);

            $table->index(['quiz_id', 'user_id', 'status']);
        });

        Schema::create('run_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('quiz_run_id')->constrained()->cascadeOnDelete();
            // Cascades so a draft question can be deleted after a test play; published questions are never deleted.
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('chosen_option_index')->nullable();
            $table->boolean('is_correct');
            $table->string('failure_reason')->nullable();
            $table->unsignedInteger('time_ms');
            $table->timestamp('created_at', 3)->nullable();
        });

        Schema::create('quiz_user_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('attempts')->default(0);
            $table->unsignedSmallInteger('best_reached')->default(0);
            $table->boolean('passed')->default(false);
            $table->timestamp('first_passed_at')->nullable();
            $table->timestamp('last_played_at');

            $table->unique(['user_id', 'quiz_id']);
            $table->index(['user_id', 'last_played_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_user_stats');
        Schema::dropIfExists('run_answers');
        Schema::dropIfExists('quiz_runs');
        Schema::dropIfExists('quiz_votes');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('quizzes');
    }
};
