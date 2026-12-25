<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'user' => fn () => ($user = $request->user()) ? [
                'id' => $user->id,
                'name' => $user->name,
                'photo' => $user->photoUrl(),
            ] : null,
            'demoAi' => config('services.ai.driver') === 'fake',
            'status' => fn () => $request->session()->get('status'),
        ];
    }
}
