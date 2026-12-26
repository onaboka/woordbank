<?php

namespace App\Http\Controllers;

use App\Services\NoteSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NoteSearchController extends Controller
{
    public function __invoke(Request $request, NoteSearch $search): JsonResponse
    {
        $data = $request->validate(['q' => ['required', 'string', 'max:100']]);

        return response()->json($search->find($request->user(), $data['q']));
    }
}
