<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FavoritesController;
use App\Http\Controllers\MatchController;
use App\Http\Controllers\MatchesController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SportsDataImportsController;
use App\Http\Controllers\StandingsController;
use App\Http\Controllers\StatisticsController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamsController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');
Route::get('/competicoes/{competition:slug}', DashboardController::class)->name('competitions.show');
Route::get('/favoritos', FavoritesController::class)->name('favorites');
Route::get('/jogos', MatchesController::class)->name('matches.index');
Route::get('/classificacao', StandingsController::class)->name('standings');
Route::get('/estatisticas', StatisticsController::class)->name('statistics');
Route::get('/noticias', NewsController::class)->name('news');
Route::get('/buscar', SearchController::class)->name('search');
Route::get('/perfil', ProfileController::class)->name('profile');
Route::get('/configuracoes', SettingsController::class)->name('settings');
Route::get('/importacoes', [SportsDataImportsController::class, 'index'])->name('imports.index');
Route::post('/importacoes/validar', [SportsDataImportsController::class, 'validateSource'])->name('imports.validate');
Route::post('/importacoes/importar', [SportsDataImportsController::class, 'importSource'])->name('imports.import');
Route::post('/importacoes/upload/validar', [SportsDataImportsController::class, 'validateUpload'])->name('imports.upload.validate');
Route::post('/importacoes/upload/importar', [SportsDataImportsController::class, 'importUpload'])->name('imports.upload.import');
Route::get('/times', TeamsController::class)->name('teams.index');
Route::get('/times/{team:slug}', [TeamController::class, 'show'])->name('teams.show');
Route::get('/jogos/{match:slug}', [MatchController::class, 'show'])->name('matches.show');
