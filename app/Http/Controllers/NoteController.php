<?php

namespace App\Http\Controllers;

use App\Http\Requests\NoteRequest;
use App\Models\Note;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** All note screens are one page: the open note, and the list of notes next to it. */
class NoteController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        $latest = $request->user()->notes()->latest('updated_at')->latest('id')->first();
        $request->session()->reflash();

        return $latest ? redirect()->route('notes.show', $latest) : redirect()->route('notes.create');
    }

    public function create(Request $request): Response
    {
        return $this->page($request, null);
    }

    public function store(NoteRequest $request): RedirectResponse
    {
        $note = $request->user()->notes()->create($request->validated());

        return redirect()->route('notes.show', $note)->with('status', 'Your note is saved.');
    }

    public function show(Request $request, Note $note): Response
    {
        Gate::authorize('view', $note);

        return $this->page($request, $note);
    }

    public function update(NoteRequest $request, Note $note): RedirectResponse
    {
        $note->update($request->validated());

        return redirect()->route('notes.show', $note)->with('status', 'Your note is saved.');
    }

    public function destroy(Note $note): RedirectResponse
    {
        Gate::authorize('delete', $note);
        $note->delete();

        // Removed from the list while another note is open: stay on that note.
        $wasOpen = url()->previous() === route('notes.show', $note);

        return ($wasOpen ? redirect()->route('notes.index') : redirect()->back(fallback: route('notes.index')))
            ->with('status', 'The note was removed.');
    }

    private function page(Request $request, ?Note $note): Response
    {
        return Inertia::render('Notes', [
            'note' => $note?->only('id', 'body', 'language'),
            'notes' => $request->user()->notes()->latest('updated_at')->latest('id')->get()->map(fn (Note $item): array => [
                'id' => $item->id,
                'title' => Str::limit(Str::before(trim($item->body), "\n"), 60),
                'language' => $item->language,
                'date' => $item->updated_at->format('j M Y'),
            ]),
        ]);
    }
}
