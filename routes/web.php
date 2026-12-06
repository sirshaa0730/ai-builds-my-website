<?php

use App\Modules\Business\Http\Controllers\BusinessController;
use App\Modules\Publishing\Http\Controllers\PublicMediaController;
use App\Modules\Publishing\Http\Controllers\PublicWebsiteController;
use App\Modules\Publishing\Http\Controllers\PublishController;
use App\Modules\Research\Http\Controllers\BusinessResearchController;
use App\Modules\Sources\Http\Controllers\BusinessSourceController;
use App\Modules\Verification\Http\Controllers\VerificationController;
use App\Modules\Website\Http\Controllers\WebsiteMediaController;
use App\Modules\Website\Http\Controllers\WebsitePreviewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BusinessController::class, 'welcome'])->name('home');

Route::post('/start', [BusinessController::class, 'start'])
    ->name('welcome.start');

Route::get('/projects', [BusinessController::class, 'projects'])
    ->name('projects.index');

Route::get('/businesses', fn () => redirect()->route('projects.index'))
    ->name('businesses.index');

Route::get('/sites/{slug}', [PublicWebsiteController::class, 'show'])
    ->name('sites.show');

Route::get('/sites/{slug}/media/{media}', [PublicMediaController::class, 'show'])
    ->name('sites.media');

Route::get('/businesses/create', [BusinessController::class, 'create'])
    ->name('businesses.create');

Route::post('/businesses', [BusinessController::class, 'store'])
    ->name('businesses.store');

Route::prefix('/businesses/{business}/sources')
    ->name('businesses.sources.')
    ->group(function (): void {
        Route::get('/', [BusinessSourceController::class, 'index'])
            ->name('index');

        Route::post('/files', [BusinessSourceController::class, 'storeFile'])
            ->name('files.store');

        Route::post('/urls', [BusinessSourceController::class, 'storeUrl'])
            ->name('urls.store');

        Route::delete('/{source}', [BusinessSourceController::class, 'destroy'])
            ->scopeBindings()
            ->name('destroy');
    });

Route::prefix('/businesses/{business}/research')
    ->name('businesses.research.')
    ->group(function (): void {
        Route::post('/', [BusinessResearchController::class, 'run'])
            ->middleware('throttle:10,1')
            ->name('run');

        Route::post('/sources/{source}/identity', [BusinessResearchController::class, 'resolveIdentity'])
            ->scopeBindings()
            ->name('sources.identity');
    });

Route::prefix('/businesses/{business}/verification')
    ->name('businesses.verification.')
    ->group(function (): void {
        Route::get('/', [VerificationController::class, 'index'])
            ->name('index');

        Route::post('/extract', [VerificationController::class, 'extract'])
            ->name('extract');

        Route::post('/facts/{fact}/confirm', [VerificationController::class, 'confirmFact'])
            ->scopeBindings()
            ->name('facts.confirm');

        Route::post('/facts/{fact}/reject', [VerificationController::class, 'rejectFact'])
            ->scopeBindings()
            ->name('facts.reject');

        Route::post('/clarifications/{clarificationQuestion}/answer', [VerificationController::class, 'answerClarification'])
            ->scopeBindings()
            ->name('clarifications.answer');
    });

Route::prefix('/businesses/{business}/website')
    ->name('businesses.website.')
    ->group(function (): void {
        Route::get('/', [WebsitePreviewController::class, 'preview'])
            ->name('preview');

        Route::post('/generate', [WebsitePreviewController::class, 'generate'])
            ->name('generate');

        Route::patch('/visual-identity', [WebsitePreviewController::class, 'updateVisualIdentity'])
            ->name('visual-identity.update');

        Route::post('/visual-identity/reset', [WebsitePreviewController::class, 'resetVisualIdentity'])
            ->name('visual-identity.reset');

        Route::post('/publish', [PublishController::class, 'publish'])
            ->name('publish');

        Route::post('/unpublish', [PublishController::class, 'unpublish'])
            ->name('unpublish');

        Route::post('/sections/{section}/regenerate', [WebsitePreviewController::class, 'regenerateSection'])
            ->name('sections.regenerate');

        Route::patch('/sections/{section}', [WebsitePreviewController::class, 'updateSection'])
            ->name('sections.update');

        Route::get('/media/{source}', [WebsitePreviewController::class, 'media'])
            ->scopeBindings()
            ->name('media');

        Route::post('/media/{source}/approve', [WebsiteMediaController::class, 'approve'])
            ->scopeBindings()
            ->name('media.approve');

        Route::delete('/media/{media}', [WebsiteMediaController::class, 'revoke'])
            ->name('media.revoke');

        Route::get('/approved-media/{media}', [WebsiteMediaController::class, 'showApproved'])
            ->name('approved-media');
    });
