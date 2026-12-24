<?php

namespace App\Services;

use App\Models\User;
use App\Models\Word;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** The vocabulary screen: filters, sorting, groups and pages. */
class VocabularyList
{
    private const PER_PAGE = 30;

    /** @param array{q: string, language: ?string, tag: ?int, sort: string} $filters */
    public function page(User $user, array $filters): LengthAwarePaginator
    {
        $query = $user->words()->with('tags:id,name');

        if ($filters['language']) {
            $query->where('language', $filters['language']);
        }

        if ($filters['tag']) {
            $query->whereHas('tags', fn ($tags) => $tags->whereKey($filters['tag']));
        }

        if ($filters['q'] !== '') {
            $like = '%'.addcslashes(str_replace('ё', 'е', Str::lower($filters['q'])), '%_\\').'%';
            $query->where(fn ($either) => $either
                ->whereRaw('lower(word) LIKE ?', [$like])
                ->orWhereRaw("replace(lower(translation), 'ё', 'е') LIKE ?", [$like]));
        }

        match ($filters['sort']) {
            'new' => $query->orderByDesc('created_at')->orderByDesc('id'),
            'za' => $query->orderByRaw('lower(word) DESC, id DESC'),
            default => $query->orderByRaw('lower(word), id'),
        };

        return $query->paginate(self::PER_PAGE)->withQueryString()->through(fn (Word $word): array => [
            'id' => $word->id,
            'word' => $word->word,
            'language' => $word->language,
            'translation' => $word->translation,
            'tags' => $word->tags->pluck('name'),
            'added' => $word->created_at->format($word->created_at->isCurrentYear() ? 'j M' : 'j M Y'),
            'group' => $filters['sort'] === 'new' ? $this->period($word->created_at) : $this->letter($word->word),
        ]);
    }

    private function period(Carbon $date): string
    {
        return match (true) {
            $date->isToday() => 'Today',
            $date->isCurrentWeek() => 'This week',
            default => 'Earlier',
        };
    }

    private function letter(string $word): string
    {
        $first = Str::upper(Str::substr(Str::ascii($word), 0, 1));

        return ctype_alpha($first) ? $first : '#';
    }
}
