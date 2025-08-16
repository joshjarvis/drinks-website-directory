<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ScreenshotController;
use App\Http\Controllers\FilterController;

// Admin routes //


// Screenshot Reviews
Route::statamic('/admin/screenshot-review', 'admin.screenshot-review', [
    'websites' => \Statamic\Facades\Entry::query()
        ->where('collection', 'websites')
]);

// API routes
Route::prefix('api')->group(function () {
    Route::get('/websites/filter', [FilterController::class, 'filter']);
});

// Public routes //
Route::statamic('/search/results', 'search.results');
Route::statamic('/websites', 'websites.index');