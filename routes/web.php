<?php

use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\AssessmentPdfController;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

Route::get('/', fn (): View => view('pages.home', [
    'dimensions' => config('assessment.dimensions'),
]))->name('home')->block();

Route::middleware('cache.headers:private;no_store')->group(function (): void {
    Route::get('/instructions', [AssessmentController::class, 'instructions'])->name('assessment.instructions')->block();
    Route::get('/assessment', [AssessmentController::class, 'show'])->name('assessment.show')->block();
    Route::get('/assessment/completed', [AssessmentController::class, 'completed'])->name('assessment.completed')->block();
    Route::get('/results', [AssessmentController::class, 'results'])->name('results')->block();
});

Route::post('/assessment', [AssessmentController::class, 'store'])->name('assessment.store')->block();
Route::post('/assessment/review', [AssessmentController::class, 'review'])->name('assessment.review')->block();
Route::post('/assessment/restart', [AssessmentController::class, 'restart'])->name('assessment.restart')->block();
Route::post('/results/pdf', AssessmentPdfController::class)
    ->middleware('throttle:assessment-pdf')
    ->name('assessment.results.pdf')
    ->block(30, 10);
