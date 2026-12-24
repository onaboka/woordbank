<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Word;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class VocabularyTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);

        $this->add('huis', 'nl', 'дом', 40);
        $this->add('Achieve', 'en', 'достигать', 0);
        $this->add('één', 'nl', 'один', 20);
        $this->add('reliable', 'en', 'надёжный', 10);
    }

    private function add(string $word, string $language, string $translation, int $daysAgo): Word
    {
        return Word::factory()->for($this->user)->create(compact('word', 'language', 'translation') + ['created_at' => now()->subDays($daysAgo)]);
    }

    /** @param list<string> $expected */
    private function assertWords(string $query, array $expected): void
    {
        $this->get("/words?{$query}")->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('words.data', fn ($rows) => collect($rows)->pluck('word')->all() === $expected));
    }

    public function test_words_are_sorted(): void
    {
        $this->assertWords('', ['Achieve', 'één', 'huis', 'reliable']);
        $this->assertWords('sort=za', ['reliable', 'huis', 'één', 'Achieve']);
        $this->assertWords('sort=new', ['Achieve', 'reliable', 'één', 'huis']);
        $this->assertWords('sort=nonsense&tag[]=1&language=xx', ['Achieve', 'één', 'huis', 'reliable']);
    }

    public function test_words_are_grouped(): void
    {
        $this->get('/words')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('words.data.0.group', 'A')->where('words.data.1.group', 'E')
            ->where('counts', ['en' => 2, 'nl' => 2]));
        $this->get('/words?sort=new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('words.data.0.group', 'Today')->where('words.data.3.group', 'Earlier'));
    }

    public function test_words_are_filtered_and_searched(): void
    {
        $tag = $this->user->tags()->create(['name' => 'Home']);
        $this->user->words()->where('word', 'huis')->sole()->tags()->attach($tag);

        $this->assertWords('language=nl', ['één', 'huis']);
        $this->assertWords("tag={$tag->id}", ['huis']);
        $this->assertWords('q=ACH', ['Achieve']);
        $this->assertWords('q='.urlencode('НАДЕЖ'), ['reliable']);
        $this->assertWords('q=%25', []);
        $this->assertWords("language=en&tag={$tag->id}", []);
    }

    public function test_the_list_has_pages_and_keeps_filters(): void
    {
        Word::factory()->for($this->user)->count(35)->create();

        $this->get('/words?language=en')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('words.data', 30)
            ->where('words.last_page', 2)
            ->where('words.next_page_url', fn (string $url) => str_contains($url, 'language=en') && str_contains($url, 'page=2')));
        $this->get('/words?page=9')->assertRedirect();
    }
}
