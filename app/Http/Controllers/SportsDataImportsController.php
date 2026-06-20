<?php

namespace App\Http\Controllers;

use App\Models\SportsDataImport;
use Inertia\Inertia;
use Inertia\Response;

class SportsDataImportsController extends Controller
{
    public function __invoke(): Response
    {
        $imports = SportsDataImport::query()
            ->with('competition:id,name,slug')
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn (SportsDataImport $import) => [
                'id' => $import->id,
                'competition' => $import->competition ? [
                    'name' => $import->competition->name,
                    'slug' => $import->competition->slug,
                ] : null,
                'source_path' => $import->source_path,
                'source_hash' => $import->source_hash,
                'status' => $import->status,
                'dry_run' => $import->dry_run,
                'teams_count' => $import->teams_count,
                'matches_count' => $import->matches_count,
                'error_message' => $import->error_message,
                'errors' => $import->errors ?? [],
                'started_at' => $import->started_at?->toIso8601String(),
                'finished_at' => $import->finished_at?->toIso8601String(),
                'created_at' => $import->created_at?->toIso8601String(),
            ])
            ->all();

        return Inertia::render('SportsDataImports', [
            'imports' => $imports,
            'summary' => [
                'total' => SportsDataImport::query()->count(),
                'imported' => SportsDataImport::query()->where('status', SportsDataImport::STATUS_IMPORTED)->count(),
                'validated' => SportsDataImport::query()->where('status', SportsDataImport::STATUS_VALIDATED)->count(),
                'failed' => SportsDataImport::query()->where('status', SportsDataImport::STATUS_FAILED)->count(),
            ],
        ]);
    }
}
