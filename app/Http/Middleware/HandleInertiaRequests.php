<?php

namespace App\Http\Middleware;

use App\Support\NotificationFeed;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $notificationFeed = app(NotificationFeed::class);

        return [
            ...parent::share($request),
            'appName' => config('app.name', 'Sports ABS'),
            'flash' => [
                'status' => $request->session()->get('status'),
            ],
            'notificationFeed' => fn () => $notificationFeed->forRequest($request),
        ];
    }
}
