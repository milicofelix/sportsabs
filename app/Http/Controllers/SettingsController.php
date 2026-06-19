<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Settings', [
            'competitions' => Competition::query()
                ->orderBy('name')
                ->get(['name', 'slug'])
                ->all(),
        ]);
    }
}
