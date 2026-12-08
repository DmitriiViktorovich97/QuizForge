<?php

use App\Http\Controllers\QuizController;
use Illuminate\Support\Facades\Route;

Route::get('/', [QuizController::class, 'index'])->name('home');
Route::post('/quizzes', [QuizController::class, 'start'])->name('quizzes.start');
Route::get('/quizzes/{attempt}', [QuizController::class, 'show'])->name('quizzes.show');
Route::post('/quizzes/{attempt}/answer', [QuizController::class, 'answer'])->name('quizzes.answer');
Route::post('/adaptation/reset', [QuizController::class, 'reset'])->name('adaptation.reset');
