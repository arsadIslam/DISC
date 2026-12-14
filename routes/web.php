<?php

use App\Http\Controllers\AssessmentController;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

Route::get('/', fn (): View => view('pages.home', [
    'dimensions' => config('assessment.dimensions'),
]))->name('home');

Route::get('/instructions', [AssessmentController::class, 'instructions'])->name('assessment.instructions');
Route::get('/assessment', [AssessmentController::class, 'show'])->name('assessment.show')->block();
Route::post('/assessment', [AssessmentController::class, 'store'])->name('assessment.store')->block();
Route::get('/assessment/completed', [AssessmentController::class, 'completed'])->name('assessment.completed');
Route::post('/assessment/restart', [AssessmentController::class, 'restart'])->name('assessment.restart')->block();

Route::get('/results', fn (): View => view('pages.results', [
    'profile' => config('demo-profile'),
    'dimensions' => config('assessment.dimensions'),
]))->name('results');
