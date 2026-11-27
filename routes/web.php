<?php

use App\Http\Controllers\ExploreController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\PlaysController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\RunController;
use App\Http\Controllers\StudioController;
use App\Http\Controllers\VoteController;
use Illuminate\Support\Facades\Route;

Route::get('/', ExploreController::class)->name('home');

Route::get('auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
Route::post('logout', [GoogleAuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('plays', PlaysController::class)->middleware('auth')->name('plays');
Route::inertia('settings', 'Settings')->middleware('auth')->name('settings');

Route::get('q/{quiz}', [QuizController::class, 'show'])->name('quizzes.show');
Route::post('q/{quiz}/vote', VoteController::class)->middleware(['auth', 'throttle:vote'])->name('quizzes.vote');
Route::post('q/{quiz}/runs', [RunController::class, 'store'])->middleware('throttle:start-run')->name('runs.store');
Route::post('runs/{run}/answers', [RunController::class, 'answer'])->name('runs.answer');
Route::post('runs/{run}/submit', [RunController::class, 'submit'])->name('runs.submit');

Route::middleware('auth')->prefix('studio')->name('studio.')->controller(StudioController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('quizzes/create', 'create')->name('quizzes.create');
    Route::post('quizzes', 'store')->name('quizzes.store');
    Route::get('quizzes/{quiz}/edit', 'edit')->name('quizzes.edit');
    Route::put('quizzes/{quiz}', 'update')->name('quizzes.update');
    Route::delete('quizzes/{quiz}', 'destroy')->name('quizzes.destroy');
    Route::post('quizzes/{quiz}/publish', 'publish')->name('quizzes.publish');
    Route::post('quizzes/{quiz}/unpublish', 'unpublish')->name('quizzes.unpublish');
    Route::post('quizzes/{quiz}/duplicate', 'duplicate')->name('quizzes.duplicate');
    Route::get('quizzes/{quiz}/stats', 'stats')->name('quizzes.stats');
});
