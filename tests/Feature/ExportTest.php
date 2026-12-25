<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Word;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-26 12:00');
        $this->user = User::factory()->create();

        $huis = Word::factory()->for($this->user)->dutch('het', 'huis', 'huizen')
            ->withSentence('Het huis is "groot", zegt hij.', 'Он говорит, что дом большой.')
            ->withSentence('Mijn huis; jouw huis.')
            ->create(['translation' => 'дом', 'description' => "A building.\nPeople live there."]);
        $huis->tags()->attach($this->user->tags()->create(['name' => 'Home']));
        Word::factory()->for($this->user)->dutch('de', 'Fiets')->create(['translation' => 'велосипед']);
        Word::factory()->for($this->user)->create(['word' => 'delay', 'translation' => 'задержка']);
        Word::factory()->create(['word' => 'secret']);
    }

    public function test_guests_cannot_export(): void
    {
        $this->get('/profile/export/nl/csv')->assertRedirect('/login');
    }

    public function test_the_profile_shows_how_many_words_each_language_has(): void
    {
        $this->actingAs($this->user)->get('/profile')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('wordCounts', ['en' => 1, 'nl' => 2]));
    }

    public function test_csv_has_the_words_of_one_language(): void
    {
        $response = $this->actingAs($this->user)->get('/profile/export/nl/csv')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertHeader('Content-Disposition', 'attachment; filename="woordbank-dutch-2026-12-26.csv"');

        $csv = $response->getContent();
        $this->assertStringStartsWith("\u{FEFF}word,article,", $csv);

        $file = fopen('php://temp', 'r+');
        fwrite($file, substr($csv, 3));
        rewind($file);
        $rows = [];
        while (($row = fgetcsv($file, escape: '')) !== false) {
            $rows[] = $row;
        }

        $this->assertSame([
            ['word', 'article', 'plural', 'translation', 'description', 'sentences', 'sentence_translations', 'tags', 'added'],
            ['Fiets', 'de', '', 'велосипед', '', '', '', '', '2026-12-26'],
            [
                'huis', 'het', 'huizen', 'дом', "A building.\nPeople live there.",
                'Het huis is "groot", zegt hij. | Mijn huis; jouw huis.', 'Он говорит, что дом большой. | ', 'Home', '2026-12-26',
            ],
        ], $rows);
    }

    public function test_json_has_the_words_of_one_language(): void
    {
        $response = $this->actingAs($this->user)->get('/profile/export/nl/json')
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="woordbank-dutch-2026-12-26.json"')
            ->assertJsonPath('language', 'nl')
            ->assertJsonCount(2, 'words')
            ->assertJsonPath('words.1', [
                'word' => 'huis',
                'article' => 'het',
                'plural' => 'huizen',
                'translation' => 'дом',
                'description' => "A building.\nPeople live there.",
                'sentences' => [
                    ['text' => 'Het huis is "groot", zegt hij.', 'translation' => 'Он говорит, что дом большой.'],
                    ['text' => 'Mijn huis; jouw huis.', 'translation' => null],
                ],
                'tags' => ['Home'],
                'added' => '2026-12-26',
            ]);
        $this->assertStringContainsString('велосипед', $response->getContent());

        $this->get('/profile/export/en/json')->assertJsonCount(1, 'words')->assertJsonPath('words.0.word', 'delay');
    }

    public function test_unknown_languages_and_formats_are_refused(): void
    {
        $this->actingAs($this->user);

        $this->get('/profile/export/fr/csv')->assertNotFound();
        $this->get('/profile/export/nl/xml')->assertNotFound();
    }
}
