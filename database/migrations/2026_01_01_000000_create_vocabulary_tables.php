<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('words', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('language', 2);
            $table->string('word', 100);
            $table->string('translation');
            $table->text('description')->nullable();
            $table->string('article', 3)->nullable();
            $table->string('plural', 100)->nullable();
            // Leitner repetition
            $table->unsignedTinyInteger('box')->default(1);
            $table->timestamp('due_at')->useCurrent();
            $table->string('last_verdict', 10)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['user_id', 'due_at']);
        });

        DB::statement('CREATE UNIQUE INDEX words_user_language_word_unique ON words (user_id, language, lower(word))');
        DB::statement("ALTER TABLE words ADD CONSTRAINT words_language_check CHECK (language IN ('en', 'nl'))");
        DB::statement('ALTER TABLE words ADD CONSTRAINT words_box_check CHECK (box BETWEEN 1 AND 5)');
        DB::statement("ALTER TABLE words ADD CONSTRAINT words_article_check CHECK (article IS NULL OR (language = 'nl' AND article IN ('de', 'het')))");

        Schema::create('sentences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('word_id')->constrained()->cascadeOnDelete();
            $table->text('text');
            $table->text('translation')->nullable();
            $table->timestamps();

            $table->index('word_id');
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 40);
            $table->timestamps();
        });

        DB::statement('CREATE UNIQUE INDEX tags_user_name_unique ON tags (user_id, lower(name))');

        Schema::create('word_tag', function (Blueprint $table) {
            $table->foreignId('word_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();

            $table->primary(['word_id', 'tag_id']);
            $table->index('tag_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('word_tag');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('sentences');
        Schema::dropIfExists('words');
    }
};
