<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Word;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class WordTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    /** @return array<string, mixed> */
    private function data(array $changes = []): array
    {
        return [
            'language' => 'nl', 'word' => 'huis', 'translation' => 'дом', 'description' => 'A place to live.',
            'article' => 'het', 'plural' => 'huizen', 'tags' => [],
            'sentences' => [['text' => 'Het huis is groot.', 'translation' => 'Дом большой.'], ['text' => '', 'translation' => '']],
            ...$changes,
        ];
    }

    public function test_a_word_can_be_added_viewed_edited_and_removed(): void
    {
        $tag = $this->user->tags()->create(['name' => 'Home']);

        $this->post('/words', $this->data(['tags' => [$tag->id]]))->assertSessionHasNoErrors();
        $word = $this->user->words()->sole();
        $this->assertSame(['Het huis is groot.'], $word->sentences->pluck('text')->all());

        $this->get("/words/{$word->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('words/Show')
            ->where('word.article', 'het')
            ->where('word.tags.0.name', 'Home')
            ->where('word.sentences.0.translation', 'Дом большой.'));

        $this->put("/words/{$word->id}", $this->data(['language' => 'en', 'word' => 'house', 'sentences' => []]))
            ->assertRedirect("/words/{$word->id}");
        $word->refresh();
        $this->assertSame('house', $word->word);
        $this->assertNull($word->article, 'Only Dutch words have an article.');
        $this->assertCount(0, $word->sentences);
        $this->assertCount(0, $word->tags);

        $this->delete("/words/{$word->id}")->assertRedirect('/words');
        $this->assertModelMissing($word);
    }

    public function test_word_data_is_validated(): void
    {
        $this->post('/words', $this->data(['language' => 'fr', 'word' => ' ', 'translation' => '', 'article' => 'the']))
            ->assertSessionHasErrors(['language', 'word', 'translation']);
        $this->post('/words', $this->data(['article' => 'the', 'sentences' => [['text' => '', 'translation' => 'Дом']]]))
            ->assertSessionHasErrors(['article', 'sentences.0.text']);
        $this->assertSame(0, Word::count());
    }

    public function test_duplicates_are_refused_only_in_the_same_language_and_for_the_same_user(): void
    {
        $word = Word::factory()->for($this->user)->create(['language' => 'nl', 'word' => 'Huis']);

        $this->post('/words', $this->data(['word' => 'huis']))->assertSessionHasErrors('word');
        $this->getJson('/words/duplicate?language=nl&word=HUIS')->assertJsonPath('duplicate.id', $word->id);
        $this->getJson("/words/duplicate?language=nl&word=huis&except={$word->id}")->assertJsonPath('duplicate', null);
        $this->getJson('/words/duplicate?language=en&word=huis')->assertJsonPath('duplicate', null);

        $this->put("/words/{$word->id}", $this->data(['word' => 'huis']))->assertSessionHasNoErrors();
        $this->post('/words', $this->data(['language' => 'en', 'word' => 'huis']))->assertSessionHasNoErrors();
        $this->actingAs(User::factory()->create())->post('/words', $this->data())->assertSessionHasNoErrors();
    }

    public function test_a_user_cannot_reach_words_of_another_user(): void
    {
        $other = Word::factory()->create(['word' => 'secret']);

        $this->get("/words/{$other->id}")->assertNotFound();
        $this->put("/words/{$other->id}", $this->data())->assertNotFound();
        $this->delete("/words/{$other->id}")->assertNotFound();
        $this->getJson('/words/duplicate?language=en&word=secret')->assertJsonPath('duplicate', null);
        $this->get('/words')->assertInertia(fn (AssertableInertia $page) => $page->has('words.data', 0));
        $this->assertModelExists($other);
    }

    public function test_a_word_cannot_use_a_tag_of_another_user(): void
    {
        $tag = User::factory()->create()->tags()->create(['name' => 'Private']);

        $this->post('/words', $this->data(['tags' => [$tag->id]]))->assertSessionHasErrors('tags.0');
    }
}
