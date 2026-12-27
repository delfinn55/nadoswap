<?php

use App\Http\Controllers\ExchangerSnapshotController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::get('/snapshots', [ExchangerSnapshotController::class, 'index'])->name('snapshots.index');
Route::view('/multi-model-analysis', 'multi-model-analysis')->name('multi-model-analysis');
Route::view('/issues', 'issues')->name('issues');
