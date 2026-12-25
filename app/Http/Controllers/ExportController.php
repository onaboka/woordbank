<?php

namespace App\Http\Controllers;

use App\Enums\Language;
use App\Services\ExportWords;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ExportController extends Controller
{
    public function __invoke(Request $request, ExportWords $export, Language $language, string $format): Response
    {
        return response($export->make($request->user(), $language, $format), headers: [
            'Content-Type' => $format === 'json' ? 'application/json' : 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$export->fileName($language, $format).'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
