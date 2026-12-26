<?php

namespace App\Services;

use App\Models\User;
use App\Models\Word;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveWord
{
    /** @param array<string, mixed> $data validated word data with sentences and tag ids */
    public function create(User $user, array $data): Word
    {
        return $this->save($user->words()->make(), $data);
    }

    /**
     * Saves a word picked in a note. A word that is already in the vocabulary stays as it is
     * and only gets the new sentence.
     *
     * @param  array<string, mixed>  $data
     * @return array{word: Word, result: 'created'|'sentence'|'nothing'}
     */
    public function pick(User $user, array $data, string $errorKey): array
    {
        $word = $user->words()->sameAs($data['language'], $data['word'])->lockForUpdate()->first();
        if (! $word) {
            return ['word' => $this->create($user, $data), 'result' => 'created'];
        }

        $new = collect($data['sentences'])->whereNotIn('text', $word->sentences()->pluck('text'));
        if ($new->isEmpty()) {
            return ['word' => $word, 'result' => 'nothing'];
        }
        if ($word->sentences()->count() + $new->count() > Word::MAX_SENTENCES) {
            throw ValidationException::withMessages([
                $errorKey => "“{$word->word}” already has ".Word::MAX_SENTENCES.' sentences. Remove one of them first.',
            ]);
        }
        $word->sentences()->createMany($new);

        return ['word' => $word, 'result' => 'sentence'];
    }

    /** @param array<string, mixed> $data */
    public function update(Word $word, array $data): Word
    {
        return $this->save($word, $data);
    }

    /** @param array<string, mixed> $data */
    private function save(Word $word, array $data): Word
    {
        try {
            return DB::transaction(function () use ($word, $data): Word {
                $word->fill(Arr::only($data, $word->getFillable()))->save();
                $word->tags()->sync($data['tags'] ?? []);

                $word->sentences()->delete();
                $word->sentences()->createMany($data['sentences'] ?? []);

                return $word;
            });
        } catch (UniqueConstraintViolationException) {
            // Two saves at the same moment. Validation catches all other duplicates.
            throw ValidationException::withMessages(['word' => 'This word is already in your vocabulary.']);
        }
    }
}
