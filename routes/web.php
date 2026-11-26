<?php

use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\RunController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Home')->name('home');

Route::get('auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
Route::post('logout', [GoogleAuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('q/{quiz}', [QuizController::class, 'show'])->name('quizzes.show');
Route::post('q/{quiz}/runs', [RunController::class, 'store'])->middleware('throttle:start-run')->name('runs.store');
Route::post('runs/{run}/answers', [RunController::class, 'answer'])->name('runs.answer');
