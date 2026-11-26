<?php

use App\Http\Controllers\QuizController;
use App\Http\Controllers\RunController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Home')->name('home');

Route::get('q/{quiz}', [QuizController::class, 'show'])->name('quizzes.show');
Route::post('q/{quiz}/runs', [RunController::class, 'store'])->middleware('throttle:start-run')->name('runs.store');
Route::post('runs/{run}/answers', [RunController::class, 'answer'])->name('runs.answer');
