<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Support\NewsFeed;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NewsController extends Controller
{
    public function __invoke(Request $request, NewsFeed $newsFeed): Response
    {
        $competition = $request->string('competition')->toString();
        $category = $request->string('category')->toString();

        return Inertia::render('News', [
            'filters' => [
                'competition' => $competition,
                'category' => $category,
            ],
            'competitions' => Competition::query()
                ->orderBy('name')
                ->get(['name', 'slug'])
                ->all(),
            'categories' => $newsFeed->categories(),
            'news' => $newsFeed->all($competition ?: null, $category ?: null)->all(),
        ]);
    }
}
