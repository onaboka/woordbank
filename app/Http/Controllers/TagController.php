<?php

namespace App\Http\Controllers;

use App\Http\Requests\TagRequest;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TagController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Tags', [
            'tags' => $request->user()->tags()->withCount('words')->orderByRaw('lower(name)')->get(['id', 'name']),
        ]);
    }

    public function store(TagRequest $request): RedirectResponse
    {
        $request->user()->tags()->create($request->validated());

        return back();
    }

    public function update(TagRequest $request, Tag $tag): RedirectResponse
    {
        $tag->update($request->validated());

        return back();
    }

    public function destroy(Tag $tag): RedirectResponse
    {
        Gate::authorize('delete', $tag);
        $tag->delete();

        return back()->with('status', "The tag “{$tag->name}” was removed. Your words are still here.");
    }
}
