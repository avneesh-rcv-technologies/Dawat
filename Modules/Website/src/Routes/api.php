<?php

use Illuminate\Support\Facades\Route;
use Modules\Website\Http\Controllers\Api\HomeController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your module. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "api" middleware group. Now create something great!
|
*/

Route::prefix('api/website')->name('api.website.')->group(function () {
    Route::post('password-suggestion', \Modules\Website\Http\Controllers\Api\PasswordSuggestionController::class)
        ->middleware('throttle:30,1')->name('password-suggestion');
    Route::get('/', [HomeController::class, 'index'])->name('home');
});

// Api\HomeController will be generated automatically by the module generator
