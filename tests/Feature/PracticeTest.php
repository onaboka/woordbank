<?php

namespace Tests\Feature;

use App\Enums\TaskType;
use App\Models\PracticeRound;
use App\Models\PracticeTask;
use App\Models\User;
use App\Models\Word;
use App\Services\Ai\AiDriver;
use App\Services\Ai\AiException;
use App\Services\Ai\AiRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PracticeTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    private function word(array $data, ?string $sentence = null, ?string $translation = null): Word
    {
        $factory = Word::factory()->for($this->user);

        return ($sentence ? $factory->withSentence($sentence, $translation) : $factory)->create($data);
    }

    private function meeting(): Word
    {
        return $this->word(
            ['language' => 'nl', 'word' => 'vergadering', 'translation' => 'совещание, надёжная встреча', 'article' => 'de', 'plural' => 'vergaderingen'],
            'De vergadering begint morgen om tien uur.',
            'Совещание начинается завтра в десять.',
        );
    }

    private function start(?string $type = null, ?string $language = null): PracticeRound
    {
        $this->post('/practice', compact('type', 'language'))->assertSessionHasNoErrors()->assertRedirect();

        return $this->user->practiceRounds()->latest('id')->firstOrFail();
    }

    private function answer(PracticeRound $round, mixed $answer, int $position = 1): PracticeTask
    {
        $this->post("/practice/{$round->id}/tasks/{$position}", ['answer' => $answer])->assertSessionHasNoErrors();

        return $round->tasks()->where('position', $position)->sole();
    }

    private function breakAi(): void
    {
        $this->app->bind(AiDriver::class, fn () => new class implements AiDriver
        {
            public function answer(AiRequest $request): array
            {
                throw new AiException('down');
            }
        });
    }

    public function test_translate_accepts_a_stored_translation_without_ai(): void
    {
        $this->meeting();
        $this->breakAi();

        foreach (['совещание', '  НАДЕЖНАЯ   встреча. ', 'Надёжная встреча, совещание'] as $answer) {
            $this->assertSame('correct', $this->answer($this->start('translate'), $answer)->verdict->value);
        }
    }

    public function test_translate_asks_ai_about_other_answers(): void
    {
        $this->meeting();

        $task = $this->answer($this->start('translate'), 'встреча');
        $this->assertSame('almost', $task->verdict->value);
        $this->assertSame('совещание, надёжная встреча', $task->attempts[0]['corrected']);
        $this->assertSame('wrong', $this->answer($this->start('translate'), 'кот')->verdict->value);
    }

    public function test_the_user_can_ask_for_the_answer(): void
    {
        $this->meeting();
        $round = $this->start('translate');

        $this->post("/practice/{$round->id}/tasks/1", ['show' => true])->assertSessionHasNoErrors();
        $this->assertSame('wrong', $round->tasks()->sole()->verdict->value);
    }

    public function test_build_accepts_the_exact_order_in_code_and_asks_ai_about_another_order(): void
    {
        $this->word(['language' => 'nl', 'word' => 'afspraak'], 'Ik heb morgen een afspraak.');

        $tokens = $this->start('build')->tasks()->sole()->prompt['tokens'];
        $this->assertNotSame(['ik', 'heb', 'morgen', 'een', 'afspraak'], $tokens);

        $this->assertSame('correct', $this->answer($this->start('build'), ['morgen', 'heb', 'ik', 'een', 'afspraak'])->verdict->value);
        $this->assertSame('wrong', $this->answer($this->start('build'), ['heb', 'ik', 'morgen', 'afspraak', 'een'])->verdict->value);
        $this->breakAi();
        $this->assertSame('correct', $this->answer($this->start('build'), ['ik', 'heb', 'morgen', 'een', 'afspraak'])->verdict->value);

        $round = $this->start('build');
        $this->post("/practice/{$round->id}/tasks/1", ['answer' => ['ik', 'heb']])->assertSessionHasErrors('answer');
    }

    public function test_question_marks_the_word_and_asks_ai(): void
    {
        $this->word(['word' => 'borrow'], 'She borrowed two books from the library.');

        $round = $this->start('question');
        $this->assertSame('borrowed', $round->tasks()->sole()->prompt['marked']);
        $this->assertSame('wrong', $this->answer($round, 'What she borrowed from the library?')->verdict->value);
        $this->assertSame('correct', $this->answer($this->start('question'), 'What did she do?')->verdict->value);
    }

    public function test_fill_the_gap_uses_other_words_and_no_ai(): void
    {
        $this->breakAi();
        $this->word(['word' => 'delay', 'translation' => 'задержка'], 'The train has a delay of twenty minutes.');
        foreach (['deadline', 'neighbour', 'umbrella'] as $word) {
            $this->word(['word' => $word, 'translation' => $word]);
        }
        $this->word(['word' => 'fiets', 'language' => 'nl']);

        $round = $this->start('gap');
        $prompt = $round->tasks()->sole()->prompt;
        $this->assertSame(['The train has a ', ' of twenty minutes.'], [$prompt['before'], $prompt['after']]);
        $this->assertEqualsCanonicalizing(['delay', 'deadline', 'neighbour', 'umbrella'], $prompt['options']);

        $this->post("/practice/{$round->id}/tasks/1", ['answer' => 'other'])->assertSessionHasErrors('answer');
        $this->assertSame('correct', $this->answer($round, 'delay')->verdict->value);
        $this->assertSame('wrong', $this->answer($this->start('gap'), 'umbrella')->verdict->value);
    }

    public function test_de_or_het_uses_only_dutch_nouns_and_no_ai(): void
    {
        $this->breakAi();
        Word::factory()->for($this->user)->dutch('het', 'huis', 'huizen')->create();
        $this->word(['language' => 'nl', 'word' => 'verhuizen']);
        $this->word(['word' => 'house']);

        $round = $this->start('article');
        $this->assertSame('huis', $round->tasks()->sole()->prompt['word']);
        $task = $this->answer($round, 'de');
        $this->assertSame('wrong', $task->verdict->value);
        $this->assertSame('het huis', $task->attempts[0]['corrected']);
        $this->assertSame('correct', $this->answer($this->start('article'), 'het')->verdict->value);
    }

    public function test_the_browser_never_gets_the_solution_before_the_answer(): void
    {
        $this->meeting();
        $forbidden = [
            'translate' => 'совещание',
            'build' => 'De vergadering begint morgen',
            'question' => 'solution',
            'article' => '"de"',
        ];

        foreach ($forbidden as $type => $secret) {
            $round = $this->start($type);
            $this->get("/practice/{$round->id}/tasks/1")->assertInertia(function (AssertableInertia $page) use ($secret): void {
                $page->component('practice/Task')->where('task.feedback', null)->missing('task.solution');
                $this->assertStringNotContainsString($secret, json_encode($page->toArray()['props']['task'], JSON_UNESCAPED_UNICODE));
            });
        }
    }

    public function test_a_mixed_round_has_all_task_types_and_five_words(): void
    {
        $this->meeting();
        foreach (['fiets', 'trein', 'auto', 'tafel', 'stoel'] as $index => $word) {
            $this->word(['language' => 'nl', 'word' => $word, 'article' => 'de', 'translation' => "слово {$index}"], "Ik zie morgen een {$word} in de stad.");
        }

        $tasks = $this->start()->tasks;
        $this->assertSame(array_column(TaskType::cases(), 'value'), $tasks->map(fn (PracticeTask $task) => $task->type->value)->all());
        $this->assertCount(5, $tasks->pluck('word_id')->unique());
    }

    public function test_the_language_filter_and_missing_task_types(): void
    {
        $this->word(['word' => 'only']);
        $this->meeting();

        $languages = $this->start(null, 'en')->tasks->map(fn (PracticeTask $task) => $task->prompt['language'])->unique()->all();
        $this->assertSame(['en'], $languages);
        $this->assertCount(1, $this->start(null, 'en')->tasks, 'A word without a sentence can only be translated.');
    }

    /** @return array<string, array{?string, ?string, string}> */
    public static function impossibleRounds(): array
    {
        return [
            'no words' => [null, 'nl', 'no Dutch words'],
            'no sentence' => ['build', null, 'needs a saved sentence'],
            'no question' => ['question', null, 'needs a saved sentence'],
            'few words' => ['gap', null, 'at least 4 words'],
            'no nouns' => ['article', null, 'needs a Dutch noun'],
            'english' => ['article', 'en', 'only with Dutch words'],
        ];
    }

    #[DataProvider('impossibleRounds')]
    public function test_the_user_learns_why_a_round_is_not_possible(?string $type, ?string $language, string $reason): void
    {
        $this->word(['word' => 'only']);

        $this->from('/practice')->post('/practice', compact('type', 'language'))->assertRedirect('/practice')->assertSessionHasErrors('practice');
        $this->assertStringContainsString($reason, session('errors')->first('practice'));
        $this->assertSame(0, PracticeRound::count());
    }

    public function test_boxes_move_up_stay_or_go_back(): void
    {
        $word = $this->meeting();

        $this->answer($this->start('translate'), 'совещание');
        $this->assertSame(2, $word->refresh()->box);
        $this->assertTrue($word->due_at->isTomorrow());

        $this->answer($this->start('translate'), 'встреча');
        $this->assertSame(2, $word->refresh()->box);
        $this->assertTrue($word->due_at->isPast());

        $word->forceFill(['box' => 5])->save();
        $this->answer($this->start('translate'), 'совещание');
        $this->assertSame(5, $word->refresh()->box);

        $this->answer($this->start('translate'), 'кот');
        $this->assertSame(1, $word->refresh()->box);
    }

    public function test_due_words_and_mistakes_come_first(): void
    {
        $words = collect(range(1, 8))->map(fn (int $n) => $this->word(['word' => "word{$n}"]));
        $words[0]->forceFill(['due_at' => now()->addDays(3)])->save();
        $words[1]->forceFill(['due_at' => now()->addDay()])->save();
        $words[7]->forceFill(['last_verdict' => 'wrong'])->save();
        $words[5]->forceFill(['due_at' => now()->subWeek()])->save();

        $round = $this->start('translate');
        $this->assertSame([$words[7]->id, $words[5]->id, $words[2]->id, $words[3]->id, $words[4]->id], $round->tasks->pluck('word_id')->all());
    }

    public function test_every_answer_is_saved_but_only_the_first_one_counts(): void
    {
        $word = $this->meeting();
        $round = $this->start('translate');
        $this->answer($round, 'кот');
        $task = $this->answer($round, 'совещание');

        $this->assertSame(['кот', 'совещание'], array_column($task->attempts, 'answer'));
        $this->assertSame('wrong', $task->verdict->value);
        $this->assertSame(1, $word->refresh()->box);
        $this->assertNotNull($round->refresh()->finished_at);
    }

    public function test_an_ai_failure_does_not_count_as_wrong(): void
    {
        $word = $this->meeting();
        $word->forceFill(['box' => 3])->save();
        $round = $this->start('translate');
        $this->breakAi();

        $this->from("/practice/{$round->id}/tasks/1")->post("/practice/{$round->id}/tasks/1", ['answer' => 'встреча'])
            ->assertRedirect("/practice/{$round->id}/tasks/1")->assertSessionHasErrors('ai');

        $task = $round->tasks()->sole();
        $this->assertNull($task->verdict);
        $this->assertSame([], $task->attempts);
        $this->assertSame(3, $word->refresh()->box);
    }

    public function test_results_show_the_score_and_the_words(): void
    {
        $this->meeting();
        $this->word(['word' => 'delay', 'translation' => 'задержка']);
        $round = $this->start('translate');

        $this->get("/practice/{$round->id}/tasks/2")->assertRedirect("/practice/{$round->id}/tasks/1");
        $this->get("/practice/{$round->id}/results")->assertRedirect("/practice/{$round->id}/tasks/1");
        $this->answer($round, 'встреча', 1);
        $this->answer($round, 'задержка', 2);
        Word::where('word', 'delay')->delete();

        $this->get("/practice/{$round->id}/results")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('practice/Results')
            ->where('answers', [false, true])
            ->where('repeat.0.word', 'vergadering')
            ->where('repeat.0.note', fn (string $note) => str_starts_with($note, 'You wrote “встреча”.'))
            ->where('known.0', ['id' => null, 'language' => 'en', 'word' => 'delay', 'translation' => 'задержка']));
    }

    public function test_one_word_can_be_practised(): void
    {
        $word = $this->meeting();
        $this->word(['word' => 'other']);

        $this->post('/practice', ['word' => $word->id])->assertSessionHasNoErrors();
        $this->assertSame([$word->id], PracticeRound::sole()->tasks->pluck('word_id')->unique()->all());
    }

    public function test_a_user_cannot_reach_rounds_of_another_user(): void
    {
        $word = $this->meeting();
        $round = $this->start('translate');
        $this->actingAs(User::factory()->create());

        $this->get("/practice/{$round->id}/tasks/1")->assertNotFound();
        $this->post("/practice/{$round->id}/tasks/1", ['answer' => 'совещание'])->assertNotFound();
        $this->get("/practice/{$round->id}/results")->assertNotFound();
        $this->post('/practice', ['word' => $word->id])->assertSessionHasErrors('word');
    }
}
