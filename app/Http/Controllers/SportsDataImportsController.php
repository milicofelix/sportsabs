<?php

namespace App\Http\Controllers;

use App\Models\SportsDataImport;
use App\Services\SportsDataImportRunner;
use App\Support\SportsDataJsonContract;
use App\Support\SportsDataImportSourceCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class SportsDataImportsController extends Controller
{
    public function index(SportsDataImportSourceCatalog $sourceCatalog, SportsDataJsonContract $jsonContract): Response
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
            'jsonContract' => $jsonContract->toArray(),
            'sources' => $sourceCatalog->all(),
            'summary' => [
                'total' => SportsDataImport::query()->count(),
                'imported' => SportsDataImport::query()->where('status', SportsDataImport::STATUS_IMPORTED)->count(),
                'validated' => SportsDataImport::query()->where('status', SportsDataImport::STATUS_VALIDATED)->count(),
                'failed' => SportsDataImport::query()->where('status', SportsDataImport::STATUS_FAILED)->count(),
            ],
        ]);
    }

    public function validateSource(
        Request $request,
        SportsDataImportRunner $runner,
        SportsDataImportSourceCatalog $sourceCatalog,
    ): RedirectResponse {
        return $this->runSource($request, $runner, $sourceCatalog, true);
    }

    public function importSource(
        Request $request,
        SportsDataImportRunner $runner,
        SportsDataImportSourceCatalog $sourceCatalog,
    ): RedirectResponse {
        return $this->runSource($request, $runner, $sourceCatalog, false);
    }

    public function validateUpload(Request $request, SportsDataImportRunner $runner): RedirectResponse
    {
        return $this->runUploadedFile($request, $runner, true);
    }

    public function importUpload(Request $request, SportsDataImportRunner $runner): RedirectResponse
    {
        return $this->runUploadedFile($request, $runner, false);
    }

    private function runSource(
        Request $request,
        SportsDataImportRunner $runner,
        SportsDataImportSourceCatalog $sourceCatalog,
        bool $dryRun,
    ): RedirectResponse {
        $validated = $request->validate([
            'source' => ['required', 'string'],
        ]);

        try {
            $result = $runner->run($sourceCatalog->pathFor($validated['source']), $dryRun);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors([
                'source' => $exception->getMessage(),
            ]);
        }

        $message = $dryRun
            ? "JSON validado: {$result->validation->teamsCount()} times e {$result->validation->matchesCount()} jogos."
            : "Importacao concluida: {$result->competition?->name}.";

        return back()->with('status', $message);
    }

    private function runUploadedFile(Request $request, SportsDataImportRunner $runner, bool $dryRun): RedirectResponse
    {
        $validated = $request->validate([
            'json_file' => ['required', 'file', 'max:5120'],
        ]);

        $file = $validated['json_file'];
        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension !== 'json') {
            return back()->withErrors([
                'json_file' => 'Envie um arquivo com extensao .json.',
            ]);
        }

        $safeName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $storedPath = $file->storeAs(
            'sports-imports',
            Str::uuid().'-'.($safeName ?: 'importacao').'.json',
            'local',
        );

        try {
            $result = $runner->run(Storage::disk('local')->path($storedPath), $dryRun);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors([
                'json_file' => $exception->getMessage(),
            ]);
        }

        $message = $dryRun
            ? "Upload validado: {$result->validation->teamsCount()} times e {$result->validation->matchesCount()} jogos."
            : "Upload importado: {$result->competition?->name}.";

        return back()->with('status', $message);
    }
}
