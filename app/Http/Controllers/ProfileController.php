<?php

namespace App\Http\Controllers;

use App\Enums\NativeLanguage;
use App\Http\Requests\PhotoRequest;
use App\Http\Requests\ProfileRequest;
use App\Models\User;
use App\Services\ExportWords;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The logged in user's own page. There is no way to ask for another user's profile. */
class ProfileController extends Controller
{
    public function show(Request $request, ExportWords $export): Response
    {
        $user = $request->user();

        return Inertia::render('Profile', [
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'birth_date' => $user->birth_date?->format('Y-m-d'),
                'native_language' => $user->native_language?->value,
            ],
            'languages' => NativeLanguage::options(),
            'wordCounts' => $export->counts($user),
            'today' => today()->format('Y-m-d'),
        ]);
    }

    public function update(ProfileRequest $request): RedirectResponse
    {
        $request->user()->update(Arr::except($request->validated(), 'current_password'));

        return back()->with('status', 'Your profile is saved.');
    }

    public function photo(Request $request): StreamedResponse
    {
        $path = $request->user()->photo_path;
        abort_unless($path && Storage::exists($path), 404);

        return Storage::response($path, headers: [
            'Cache-Control' => 'private, max-age=604800',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function storePhoto(PhotoRequest $request): RedirectResponse
    {
        $path = $request->file('photo')->store('photos');
        abort_if($path === false, 500, 'The photo could not be saved.');
        $this->replacePhoto($request->user(), $path);

        return back()->with('status', 'Your photo is saved.');
    }

    public function destroyPhoto(Request $request): RedirectResponse
    {
        $this->replacePhoto($request->user(), null);

        return back()->with('status', 'Your photo was removed.');
    }

    private function replacePhoto(User $user, ?string $path): void
    {
        $old = $user->photo_path;
        $user->forceFill(['photo_path' => $path])->save();

        if ($old) {
            Storage::delete($old);
        }
    }
}
