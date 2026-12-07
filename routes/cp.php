<?php

use AssetFeed\StatamicAiDetector\Http\Controllers\CheckController;
use Illuminate\Support\Facades\Route;

// Statamic mounts this file under the CP prefix with its auth, session and CSRF middleware.
Route::post('ai-detector/check', CheckController::class)->name('ai-detector.check');
