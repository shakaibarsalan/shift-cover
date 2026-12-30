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
        $user = $request->user();

        return [
            ...parent::share($request),
            'me' => $user ? ['id' => $user->id, 'name' => $user->name, 'manager' => $user->isManager()] : null,
            'said' => fn () => $request->session()->get('said'),
        ];
    }
}
