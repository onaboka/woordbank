<?php

namespace App\Services;

use App\Enums\Language;
use App\Models\Sentence;
use App\Models\Tag;
use App\Models\User;
use App\Models\Word;

/** Makes one file with all words of one language. */
class ExportWords
{
    public const FORMATS = ['csv', 'json'];

    private const COLUMNS = [
        'word', 'article', 'plural', 'translation', 'description', 'sentences', 'sentence_translations', 'tags', 'added',
    ];

    /** Several values in one CSV cell. */
    private const SEPARATOR = ' | ';

    /** @return array<string, int> number of words by language */
    public function counts(User $user): array
    {
        $counts = $user->words()->toBase()->selectRaw('language, count(*) as total')->groupBy('language')->pluck('total', 'language');

        return array_combine(
            array_column(Language::cases(), 'value'),
            array_map(fn (Language $language): int => (int) ($counts[$language->value] ?? 0), Language::cases()),
        );
    }

    public function fileName(Language $language, string $format): string
    {
        return 'woordbank-'.strtolower($language->label()).'-'.today()->format('Y-m-d').'.'.$format;
    }

    public function make(User $user, Language $language, string $format): string
    {
        $words = $user->words()
            ->where('language', $language)
            ->with(['sentences', 'tags'])
            ->orderByRaw('lower(word), id')
            ->get()
            ->map(fn (Word $word): array => $this->row($word))
            ->all();

        return $format === 'json' ? $this->json($language, $words) : $this->csv($words);
    }

    /** @return array<string, mixed> */
    private function row(Word $word): array
    {
        return [
            'word' => $word->word,
            'article' => $word->article,
            'plural' => $word->plural,
            'translation' => $word->translation,
            'description' => $word->description,
            'sentences' => $word->sentences
                ->map(fn (Sentence $sentence): array => ['text' => $sentence->text, 'translation' => $sentence->translation])
                ->all(),
            'tags' => $word->tags->map(fn (Tag $tag): string => $tag->name)->all(),
            'added' => $word->created_at->format('Y-m-d'),
        ];
    }

    /** @param list<array<string, mixed>> $words */
    private function json(Language $language, array $words): string
    {
        return json_encode(
            ['language' => $language->value, 'exported' => today()->format('Y-m-d'), 'words' => $words],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        )."\n";
    }

    /** @param list<array<string, mixed>> $words */
    private function csv(array $words): string
    {
        $file = fopen('php://temp', 'r+');
        // Excel needs this mark to show Russian letters correctly.
        fwrite($file, "\u{FEFF}");
        $write = fn (array $cells) => fputcsv($file, $cells, escape: '', eol: "\r\n");

        $write(self::COLUMNS);
        foreach ($words as $word) {
            $write([
                $word['word'],
                $word['article'],
                $word['plural'],
                $word['translation'],
                $word['description'],
                implode(self::SEPARATOR, array_column($word['sentences'], 'text')),
                implode(self::SEPARATOR, array_column($word['sentences'], 'translation')),
                implode(self::SEPARATOR, $word['tags']),
                $word['added'],
            ]);
        }

        rewind($file);
        $csv = stream_get_contents($file);
        fclose($file);

        return $csv;
    }
}
