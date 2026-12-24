<?php

namespace App\Http\Controllers;

use App\Enums\Language;
use App\Services\Ai\Ai;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** AI help for the forms. The user reviews every suggestion before saving. */
class AiController extends Controller
{
    public function word(Request $request, Ai $ai): JsonResponse
    {
        $data = $request->validate([
            'language' => ['required', Rule::enum(Language::class)],
            'word' => ['required', 'string', 'max:100'],
        ]);

        return response()->json($ai->suggestWord($request->user(), Language::from($data['language']), $data['word']));
    }

    public function picks(Request $request, Ai $ai): JsonResponse
    {
        $data = $request->validate([
            'picks' => ['required', 'array', 'list', 'max:20'],
            'picks.*.text' => ['required', 'string', 'max:100'],
            'picks.*.sentence' => ['required', 'string', 'max:500'],
        ]);

        return response()->json(['cards' => $ai->suggestPicks($request->user(), $data['picks'])]);
    }
}
