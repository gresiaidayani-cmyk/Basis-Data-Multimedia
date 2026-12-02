<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ImageController;

// Route pencarian
Route::get('/images/search', [ImageController::class, 'searchForm'])
    ->name('images.search.form');

Route::post('/images/search', [ImageController::class, 'search'])
    ->name('images.search');

// Route reindex
Route::post('/images/reindex', [ImageController::class, 'reindex'])
    ->name('images.reindex');

// Route CRUD
Route::resource('images', ImageController::class);