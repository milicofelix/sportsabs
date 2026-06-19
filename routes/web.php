<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FavoritesController;
use App\Http\Controllers\MatchController;
use App\Http\Controllers\MatchesController;
use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');
Route::get('/competicoes/{competition:slug}', DashboardController::class)->name('competitions.show');
Route::get('/favoritos', FavoritesController::class)->name('favorites');
Route::get('/jogos', MatchesController::class)->name('matches.index');
Route::get('/times/{team:slug}', [TeamController::class, 'show'])->name('teams.show');
Route::get('/jogos/{match:slug}', [MatchController::class, 'show'])->name('matches.show');
