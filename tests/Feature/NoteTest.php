<?php

namespace Tests\Feature;

use App\Enums\Language;
use App\Models\Note;
use App\Models\User;
use App\Models\Word;
use App\Services\Ai\AiDriver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class NoteTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_a_note_can_be_created_edited_and_removed(): void
    {
        $this->get('/notes')->assertRedirect('/notes/create');
        $this->post('/notes', ['body' => ''])->assertSessionHasErrors(['body', 'language']);
        $this->post('/notes', ['body' => "De trein.\nThe bus.", 'language' => 'nl']);
        $note = $this->user->notes()->sole();

        $this->get("/notes/{$note->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Notes')->where('note.body', "De trein.\nThe bus.")->where('notes.0.title', 'De trein.'));

        $this->put("/notes/{$note->id}", ['body' => 'New text.', 'language' => 'en'])->assertRedirect("/notes/{$note->id}");
        $this->assertSame('New text.', $note->fresh()->body);
        $this->assertSame(Language::English, $note->fresh()->language);

        $this->from("/notes/{$note->id}")->delete("/notes/{$note->id}")->assertRedirect('/notes');
        $this->assertModelMissing($note);
    }

    public function test_the_open_note_stays_open_when_another_one_is_removed(): void
    {
        $open = $this->user->notes()->create(['body' => 'De trein.', 'language' => 'nl']);
        $other = $this->user->notes()->create(['body' => 'The bus.', 'language' => 'en']);
        $third = $this->user->notes()->create(['body' => 'The car.', 'language' => 'en']);

        $this->from("/notes/{$open->id}")->delete("/notes/{$other->id}")->assertRedirect("/notes/{$open->id}");
        $this->from('/notes/create')->delete("/notes/{$third->id}")->assertRedirect('/notes/create');
        $this->assertSame([$open->id], $this->user->notes()->pluck('id')->all());
    }

    public function test_the_list_has_the_language_of_each_note(): void
    {
        $this->user->notes()->create(['body' => 'An old note without a language.']);
        $this->travel(1)->minutes();
        $this->user->notes()->create(['body' => 'De trein.', 'language' => 'nl']);
        $this->travel(1)->minutes();
        $this->user->notes()->create(['body' => 'The bus.', 'language' => 'en']);

        $this->get('/notes/create')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('notes', fn ($notes) => collect($notes)->pluck('language')->all() === ['en', 'nl', null]));
    }

    public function test_a_note_needs_a_known_language(): void
    {
        $this->post('/notes', ['body' => 'De trein.'])->assertSessionHasErrors('language');
        $this->post('/notes', ['body' => 'Le train.', 'language' => 'fr'])->assertSessionHasErrors('language');
        $this->assertSame(0, $this->user->notes()->count());
    }

    public function test_a_user_cannot_reach_notes_of_another_user(): void
    {
        /** @var Note $note */
        $note = User::factory()->create()->notes()->create(['body' => 'Private']);

        $this->get("/notes/{$note->id}")->assertNotFound();
        $this->put("/notes/{$note->id}", ['body' => 'Mine', 'language' => 'nl'])->assertNotFound();
        $this->delete("/notes/{$note->id}")->assertNotFound();
        $this->get('/notes/create')->assertInertia(fn (AssertableInertia $page) => $page->has('notes', 0));
        $this->assertSame('Private', $note->fresh()->body);
    }

    public function test_ai_suggests_cards_for_picked_words(): void
    {
        $this->postJson('/ai/picks', ['picks' => [
            ['text' => 'rustige', 'sentence' => 'We zoeken een rustige buurt.'],
            ['text' => 'umbrella', 'sentence' => 'Can you lend me your umbrella?'],
            ['text' => 'weather', 'sentence' => 'The weather is good.'],
        ]])->assertOk()
            ->assertJsonPath('cards.0', ['language' => 'nl', 'word' => 'rustig', 'translation' => 'спокойный', 'description' => 'Quiet, without noise or stress.', 'article' => '', 'plural' => ''])
            ->assertJsonPath('cards.1.translation', 'зонт')
            ->assertJsonPath('cards.2.language', 'en');
    }

    public function test_a_picked_phrase_becomes_one_card(): void
    {
        $this->postJson('/ai/picks', ['picks' => [
            ['text' => 'heeft vertraging', 'sentence' => 'De trein heeft vertraging.'],
            ['text' => 'De trein', 'sentence' => 'De trein heeft vertraging.'],
            ['text' => 'mijn nieuwe fiets', 'sentence' => 'Dit is mijn nieuwe fiets.'],
        ]])->assertOk()
            ->assertJsonCount(3, 'cards')
            ->assertJsonPath('cards.0', ['language' => 'nl', 'word' => 'heeft vertraging', 'translation' => 'опаздывает', 'description' => 'It comes later than planned.', 'article' => '', 'plural' => ''])
            ->assertJsonPath('cards.1.word', 'trein')
            ->assertJsonPath('cards.1.article', 'de')
            ->assertJsonPath('cards.2.word', 'mijn nieuwe fiets');
    }

    public function test_a_phrase_is_not_cut_to_one_word_by_ai(): void
    {
        $this->mock(AiDriver::class)->shouldReceive('answer')->once()->andReturn(['cards' => [[
            'index' => 0, 'language' => 'nl', 'word' => 'vertraging', 'translation' => 'опаздывает',
            'description' => 'It comes later than planned.', 'article' => 'de', 'plural' => 'vertragingen',
        ]]]);

        $this->postJson('/ai/picks', ['picks' => [['text' => 'Heeft vertraging', 'sentence' => 'De trein heeft vertraging.']]])
            ->assertOk()
            ->assertJsonPath('cards.0.word', 'heeft vertraging')
            ->assertJsonPath('cards.0.article', '')
            ->assertJsonPath('cards.0.plural', '');
    }

    public function test_picked_words_are_saved_with_the_whole_sentence(): void
    {
        $card = ['language' => 'nl', 'word' => 'trein', 'translation' => 'поезд', 'description' => 'It moves on rails.', 'article' => 'de', 'plural' => 'treinen', 'sentence' => 'De trein heeft vertraging.'];

        $this->post('/words/batch', ['words' => [$card, ['word' => 'vertraging', 'article' => ''] + $card]])->assertSessionHasNoErrors();

        $word = $this->user->words()->where('word', 'trein')->sole();
        $this->assertSame('de', $word->article);
        $this->assertSame('De trein heeft vertraging.', $word->sentences()->sole()->text);
        $this->assertSame(2, $this->user->words()->count());
    }

    /** @return array<string, string> */
    private function card(string $word, string $sentence): array
    {
        return ['language' => 'nl', 'word' => $word, 'translation' => 'слово', 'description' => 'New text.', 'sentence' => $sentence];
    }

    public function test_a_known_word_gets_the_new_sentence_and_does_not_change(): void
    {
        $word = Word::factory()->for($this->user)->dutch('de', 'trein', 'treinen')->create(['translation' => 'поезд', 'box' => 3]);
        $word->sentences()->create(['text' => 'De trein is laat.', 'translation' => 'Поезд опаздывает.']);

        $this->post('/words/batch', ['words' => [$this->card('Trein', 'Ik neem de trein.')]])
            ->assertSessionHasNoErrors()
            ->assertRedirect("/words/{$word->id}")
            ->assertSessionHas('status', '1 sentence was added.');

        $this->assertSame(['De trein is laat.', 'Ik neem de trein.'], $word->sentences()->pluck('text')->all());
        $this->assertSame('Поезд опаздывает.', $word->sentences()->first()->translation);
        $this->assertSame(['trein', 'поезд', 'treinen', 3], array_values($word->fresh()->only('word', 'translation', 'plural', 'box')));

        // The same sentence again is not saved two times.
        $this->post('/words/batch', ['words' => [$this->card('trein', 'Ik neem de trein.')]])
            ->assertSessionHas('status', 'You already saved this word with this sentence.');
        $this->assertSame(2, $word->sentences()->count());
    }

    public function test_one_new_word_can_be_picked_in_two_sentences(): void
    {
        $this->post('/words/batch', ['words' => [
            $this->card('bus', 'De bus is laat.'),
            $this->card('Bus', 'Ik neem de bus.'),
            $this->card('halte', 'Dit is de halte.'),
        ]])->assertSessionHasNoErrors()->assertSessionHas('status', '2 words were saved. 1 sentence was added.');

        $this->assertSame(2, $this->user->words()->count());
        $this->assertSame(2, $this->user->words()->where('word', 'bus')->sole()->sentences()->count());
    }

    public function test_a_word_of_another_user_or_language_is_not_changed(): void
    {
        $other = Word::factory()->create(['language' => 'nl', 'word' => 'bus']);
        $english = Word::factory()->for($this->user)->create(['language' => 'en', 'word' => 'bus']);
        $before = [$other->sentences()->count(), $english->sentences()->count()];

        $this->post('/words/batch', ['words' => [$this->card('bus', 'Ik neem de bus.')]])->assertSessionHas('status', '1 word was saved.');

        $this->assertSame($before, [$other->sentences()->count(), $english->sentences()->count()]);
        $this->assertSame(2, $this->user->words()->count());
    }

    public function test_nothing_is_saved_when_a_word_has_too_many_sentences(): void
    {
        $word = Word::factory()->for($this->user)->create(['language' => 'nl', 'word' => 'trein']);
        $word->sentences()->delete();
        $word->sentences()->createMany(array_map(fn (int $number) => ['text' => "Zin {$number}."], range(1, Word::MAX_SENTENCES)));

        $this->post('/words/batch', ['words' => [$this->card('bus', 'Een zin.'), $this->card('trein', 'Een zin.')]])
            ->assertSessionHasErrors('words.1.word');

        $this->assertSame(1, $this->user->words()->count());
        $this->assertSame(Word::MAX_SENTENCES, $word->sentences()->count());
    }
}
