<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'flash' => [
                'status' => fn () => $request->session()->get('status'),
            ],
            // Data ringkas admin yang sedang masuk, untuk sidebar LayoutAdmin
            'peranAdmin' => fn () => $request->user('admin')?->peran,
            'namaAdmin' => fn () => $request->user('admin')?->nama,
            'jenjangAdmin' => fn () => $request->user('admin')?->jenjang,
        ];
    }
}