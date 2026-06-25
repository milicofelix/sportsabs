<?php

namespace App\Http\Controllers;

use App\Models\SportsDataImport;
use App\Services\MatchDataImportRunner;
use App\Services\SportsDataImportRunner;
use App\Services\TeamDataImportRunner;
use App\Services\TeamStatisticsImportRunner;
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

    public function validateTeamUpload(Request $request, TeamDataImportRunner $runner): RedirectResponse
    {
        return $this->runUploadedTeamFile($request, $runner, true);
    }

    public function importTeamUpload(Request $request, TeamDataImportRunner $runner): RedirectResponse
    {
        return $this->runUploadedTeamFile($request, $runner, false);
    }

    public function validateTeamStatisticsUpload(Request $request, TeamStatisticsImportRunner $runner): RedirectResponse
    {
        return $this->runUploadedTeamStatisticsFile($request, $runner, true);
    }

    public function importTeamStatisticsUpload(Request $request, TeamStatisticsImportRunner $runner): RedirectResponse
    {
        return $this->runUploadedTeamStatisticsFile($request, $runner, false);
    }

    public function validateMatchUpload(Request $request, MatchDataImportRunner $runner): RedirectResponse
    {
        return $this->runUploadedMatchFile($request, $runner, true);
    }

    public function importMatchUpload(Request $request, MatchDataImportRunner $runner): RedirectResponse
    {
        return $this->runUploadedMatchFile($request, $runner, false);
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

    private function runUploadedTeamFile(Request $request, TeamDataImportRunner $runner, bool $dryRun): RedirectResponse
    {
        $validated = $request->validate([
            'team_json_file' => ['required', 'file', 'max:2048'],
        ]);

        $file = $validated['team_json_file'];
        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension !== 'json') {
            return back()->withErrors([
                'team_json_file' => 'Envie um arquivo de time com extensao .json.',
            ]);
        }

        $safeName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $storedPath = $file->storeAs(
            'sports-team-imports',
            Str::uuid().'-'.($safeName ?: 'time').'.json',
            'local',
        );

        try {
            $result = $runner->run(Storage::disk('local')->path($storedPath), $dryRun);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors([
                'team_json_file' => $exception->getMessage(),
            ]);
        }

        $message = $dryRun
            ? 'JSON de time validado: 1 time.'
            : "Time importado: {$result->team?->name}.";

        return back()->with('status', $message);
    }

    private function runUploadedTeamStatisticsFile(Request $request, TeamStatisticsImportRunner $runner, bool $dryRun): RedirectResponse
    {
        $validated = $request->validate([
            'team_statistics_json_file' => ['required', 'file', 'max:2048'],
        ]);

        $file = $validated['team_statistics_json_file'];
        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension !== 'json') {
            return back()->withErrors([
                'team_statistics_json_file' => 'Envie um arquivo de estatisticas com extensao .json.',
            ]);
        }

        $safeName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $storedPath = $file->storeAs(
            'sports-team-statistics-imports',
            Str::uuid().'-'.($safeName ?: 'estatisticas-time').'.json',
            'local',
        );

        try {
            $result = $runner->run(Storage::disk('local')->path($storedPath), $dryRun);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors([
                'team_statistics_json_file' => $exception->getMessage(),
            ]);
        }

        $message = $dryRun
            ? 'JSON de estatisticas validado: 1 time.'
            : "Estatisticas importadas: {$result->team?->name} ({$result->playersImported} jogadores).";

        return back()->with('status', $message);
    }

    private function runUploadedMatchFile(Request $request, MatchDataImportRunner $runner, bool $dryRun): RedirectResponse
    {
        $validated = $request->validate([
            'match_json_file' => ['required', 'file', 'max:2048'],
        ]);

        $file = $validated['match_json_file'];
        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension !== 'json') {
            return back()->withErrors([
                'match_json_file' => 'Envie um arquivo de jogos com extensao .json.',
            ]);
        }

        $safeName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $storedPath = $file->storeAs(
            'sports-match-imports',
            Str::uuid().'-'.($safeName ?: 'jogos').'.json',
            'local',
        );

        try {
            $result = $runner->run(Storage::disk('local')->path($storedPath), $dryRun);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors([
                'match_json_file' => $exception->getMessage(),
            ]);
        }

        $message = $dryRun
            ? "JSON de jogos validado: {$result->validation->matchesCount()} jogo(s)."
            : "Jogos importados: {$result->matchesImported}.";

        return back()->with('status', $message);
    }
}
