<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practice_rounds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20)->nullable()->comment('empty = mixed round');
            $table->string('language', 2)->nullable()->comment('empty = both languages');
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });

        Schema::create('practice_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('practice_round_id')->constrained()->cascadeOnDelete();
            // The task keeps its own copy of the word, so results stay readable after a word is removed.
            $table->foreignId('word_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('type', 20);
            $table->jsonb('prompt')->comment('sent to the browser');
            $table->jsonb('solution')->comment('server only until the task is answered');
            $table->string('verdict', 10)->nullable()->comment('first answer, used for the score and repetition');
            $table->jsonb('attempts')->comment('every answer, also "Try again"');
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();

            $table->unique(['practice_round_id', 'position']);
            $table->index('word_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practice_tasks');
        Schema::dropIfExists('practice_rounds');
    }
};
