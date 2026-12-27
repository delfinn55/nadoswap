<?php

use App\Http\Controllers\ExchangerSnapshotController;
use App\Http\Controllers\ResearchSessionController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::get('/snapshots', [ExchangerSnapshotController::class, 'index'])->name('snapshots.index');
Route::view('/repositories', 'repositories')->name('repositories');
Route::view('/multi-model-analysis', 'multi-model-analysis')->name('multi-model-analysis');
Route::view('/issues', 'issues')->name('issues');

Route::get('/sessions', [ResearchSessionController::class, 'index'])->name('research.index');
Route::get('/sessions/{key}', [ResearchSessionController::class, 'show'])->name('research.show');
Route::get('/sessions/{key}/download', [ResearchSessionController::class, 'download'])->name('research.archive');
