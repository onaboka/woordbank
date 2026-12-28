<?php

namespace App\Http\Controllers;

use App\Enums\Language;
use App\Http\Requests\PickedWordsRequest;
use App\Http\Requests\VocabularyRequest;
use App\Http\Requests\WordRequest;
use App\Models\Word;
use App\Services\SaveWord;
use App\Services\VocabularyList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class WordController extends Controller
{
    public function index(VocabularyRequest $request, VocabularyList $list): Response|RedirectResponse
    {
        $user = $request->user();
        $words = $list->page($user, $request->filters());

        // For example after the last word of the last page was removed.
        if ($words->currentPage() > $words->lastPage()) {
            return redirect()->to($words->url($words->lastPage()));
        }

        $counts = $user->words()->toBase()->selectRaw('language, count(*) AS total')->groupBy('language')->pluck('total', 'language');

        return Inertia::render('words/Index', [
            'words' => $words,
            'filters' => $request->filters(),
            'counts' => ['en' => (int) $counts->get('en', 0), 'nl' => (int) $counts->get('nl', 0)],
            'tags' => $this->tags($request),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('words/Create', ['tags' => $this->tags($request)]);
    }

    public function store(WordRequest $request, SaveWord $save): RedirectResponse
    {
        $word = $save->create($request->user(), $request->validated());

        return redirect()->route('words.show', $word)->with('status', "“{$word->word}” was saved.");
    }

    /** Saves the words that were picked in a note. */
    public function storeMany(PickedWordsRequest $request, SaveWord $save): RedirectResponse
    {
        $picks = DB::transaction(fn () => $request->words()
            ->map(fn (array $word, int $index): array => $save->pick($request->user(), $word, "words.{$index}.word")));

        $created = $picks->where('result', 'created')->count();
        $added = $picks->where('result', 'sentence')->count();
        $status = collect([
            $created ? ($created === 1 ? '1 word was saved.' : "{$created} words were saved.") : null,
            $added ? ($added === 1 ? '1 sentence was added.' : "{$added} sentences were added.") : null,
        ])->filter()->implode(' ') ?: 'You already saved this word with this sentence.';

        // Only one known word: show it with its sentences. It is not at the top of the list.
        $words = $picks->pluck('word')->unique('id');
        $target = $created === 0 && $words->count() === 1
            ? redirect()->route('words.show', $words->first())
            : redirect()->route('words.index', ['sort' => 'new']);

        return $target->with('status', $status);
    }

    public function show(Request $request, Word $word): Response
    {
        Gate::authorize('view', $word);
        $word->load('sentences:id,word_id,text,translation', 'tags:id,name');

        return Inertia::render('words/Show', [
            'word' => [
                ...$word->only('id', 'language', 'word', 'translation', 'description', 'article', 'plural'),
                'sentences' => $word->sentences->map->only('id', 'text', 'translation'),
                'tags' => $word->tags->map->only('id', 'name'),
                'added' => $word->created_at->format('j M Y'),
            ],
            'tags' => $this->tags($request),
        ]);
    }

    public function update(WordRequest $request, Word $word, SaveWord $save): RedirectResponse
    {
        $save->update($word, $request->validated());

        return redirect()->route('words.show', $word)->with('status', 'Your changes are saved.');
    }

    public function destroy(Request $request, Word $word): RedirectResponse
    {
        Gate::authorize('delete', $word);
        $word->delete();

        // From the list, go back to the same filters and page.
        $target = $request->boolean('stay') ? back() : redirect()->route('words.index');

        return $target->with('status', "“{$word->word}” was removed.");
    }

    /** Tells the form early that a word already exists. */
    public function duplicate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'language' => ['required', Rule::enum(Language::class)],
            'word' => ['required', 'string', 'max:100'],
            'except' => ['nullable', 'integer'],
        ]);

        $word = $request->user()->words()
            ->sameAs($data['language'], $data['word'])
            ->when($data['except'] ?? null, fn ($query, $id) => $query->whereKeyNot($id))
            ->first();

        return response()->json(['duplicate' => $word?->only('id', 'word', 'translation')]);
    }

    private function tags(Request $request): mixed
    {
        return $request->user()->tags()->orderByRaw('lower(name)')->get(['id', 'name']);
    }
}
