<?php

use App\Http\Controllers\Api\BlogController;
use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\FormController;
use App\Http\Controllers\Api\ProjectController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public API for the Oikko website (prefix: /v1, no /api)
|--------------------------------------------------------------------------
| Admin panel: /admin. General limit: the "api" limiter (API_RATE_LIMIT per minute per IP).
*/

Route::prefix('v1')->name('api.')->group(function () {
    Route::get('/site', [ContentController::class, 'site'])->name('site');
    Route::get('/bootstrap', [ContentController::class, 'bootstrap'])->name('bootstrap');
    Route::get('/home', [ContentController::class, 'home'])->name('home');
    Route::get('/categories', [ContentController::class, 'categories'])->name('categories');
    Route::get('/sliders', [ContentController::class, 'sliders'])->name('sliders');

    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/{slug}', [ProjectController::class, 'show'])->name('projects.show');

    Route::get('/funds', [ContentController::class, 'funds'])->name('funds.index');
    Route::get('/funds/{slug}', [ContentController::class, 'fund'])->name('funds.show');
    Route::get('/donation', [ContentController::class, 'donation'])->name('donation');

    Route::get('/gallery', [ContentController::class, 'gallery'])->name('gallery');
    Route::get('/team', [ContentController::class, 'team'])->name('team');
    Route::get('/founder', [ContentController::class, 'founder'])->name('founder');
    Route::get('/milestones', [ContentController::class, 'milestones'])->name('milestones');
    Route::get('/partners', [ContentController::class, 'partners'])->name('partners');
    Route::get('/join-types', [ContentController::class, 'joinTypes'])->name('join-types');

    Route::get('/blog-topics', [BlogController::class, 'topics'])->name('blogs.topics');
    Route::get('/blogs', [BlogController::class, 'index'])->name('blogs.index');
    Route::get('/blogs/{slug}', [BlogController::class, 'show'])->name('blogs.show');

    Route::get('/pages', [ContentController::class, 'pages'])->name('pages.index');
    Route::get('/pages/{slug}', [ContentController::class, 'page'])->name('pages.show');

    // Website forms: each has its own limiter (see AppServiceProvider) + optional Cloudflare Turnstile
    Route::post('/contact', [FormController::class, 'contact'])->middleware(['throttle:contact', 'turnstile'])->name('forms.contact');
    Route::post('/join', [FormController::class, 'join'])->middleware(['throttle:join', 'turnstile'])->name('forms.join');
    Route::post('/donations', [FormController::class, 'donation'])->middleware(['throttle:donation', 'turnstile'])->name('forms.donation');
    Route::post('/newsletter', [FormController::class, 'newsletter'])->middleware(['throttle:newsletter', 'turnstile'])->name('forms.newsletter');
});
