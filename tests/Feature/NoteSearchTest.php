<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Word;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoteSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    private function note(string $body): int
    {
        return $this->user->notes()->create(['body' => $body, 'language' => 'nl'])->id;
    }

    /** @param list<int> $expected */
    private function assertFinds(string $query, array $expected): void
    {
        $ids = $this->getJson('/notes/search?'.http_build_query(['q' => $query]))->assertOk()->json('notes.*.id');
        $this->assertEqualsCanonicalizing($expected, $ids, "Search: {$query}");
    }

    public function test_notes_are_found_by_a_word_in_their_text(): void
    {
        $train = $this->note("Eerste regel.\nDe treinen hebben vertraging.");
        $bus = $this->note('This bus is late. 100% sure.');

        $this->assertFinds('TREIN', [$train]);
        $this->assertFinds('hebben   vertraging', [$train]);
        $this->assertFinds('is', [$bus]);
        $this->assertFinds('his', []);
        $this->assertFinds('100%', [$bus]);
        $this->assertFinds('.*', []);

        $this->getJson('/notes/search?q=trein')->assertExactJson([
            'also' => [],
            'notes' => [['id' => $train, 'before' => 'De ', 'match' => 'treinen', 'after' => ' hebben vertraging.']],
        ]);
    }

    public function test_the_vocabulary_helps_to_find_notes(): void
    {
        Word::factory()->for($this->user)->dutch('het', 'huis', 'huizen')->create(['translation' => 'жильё, дом']);
        Word::factory()->dutch('de', 'woning')->create(['translation' => 'дом']);
        $one = $this->note('Mijn huis is klein.');
        $many = $this->note('Oude huizen zijn mooi.');
        $this->note('Een woning in Utrecht.');

        $this->assertFinds('huis', [$one, $many]);
        $this->assertFinds('huizen', [$one, $many]);
        $this->assertFinds('Дом', [$one, $many]);
        $this->assertFinds('жилье', [$one, $many]);
        $this->assertFinds('до', []);
        $this->getJson('/notes/search?q=huis')->assertJsonPath('also', ['huizen']);
    }

    public function test_a_long_line_is_cut_around_the_word(): void
    {
        $this->note(str_repeat('één ', 50).'Fiets'.str_repeat(' twee', 50));

        $found = $this->getJson('/notes/search?q=fiets')->json('notes.0');
        $this->assertSame('Fiets', $found['match']);
        $this->assertStringStartsWith('…', $found['before']);
        $this->assertStringEndsWith('…', $found['after']);
        $this->assertLessThan(140, mb_strlen(implode('', array_slice($found, 1))));
    }

    public function test_only_own_notes_are_searched(): void
    {
        User::factory()->create()->notes()->create(['body' => 'Geheime trein', 'language' => 'nl']);

        $this->assertFinds('trein', []);
        $this->getJson('/notes/search')->assertUnprocessable();
        $this->getJson('/notes/search?q[]=a')->assertUnprocessable();
        $this->post('/logout');
        $this->getJson('/notes/search?q=trein')->assertUnauthorized();
    }
}
