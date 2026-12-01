<?php

use App\Http\Controllers\BlogController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\QuoteRequestController;
use App\Http\Controllers\TrainingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');

Route::get('realisations', [PageController::class, 'projects'])->name('projects');
Route::get('realisations/{project}', [PageController::class, 'project'])->name('projects.show');
Route::get('contact', [PageController::class, 'contact'])->name('contact');

Route::get('formations', [TrainingController::class, 'index'])->name('trainings.index');
Route::get('formations/{training}', [TrainingController::class, 'show'])->name('trainings.show');
Route::post('formations/{training}/inscription', [TrainingController::class, 'register'])
    ->middleware('throttle:5,1')
    ->name('trainings.register');

Route::get('publications', [BlogController::class, 'index'])->name('blog.index');
Route::get('publications/categorie/{category}', [BlogController::class, 'category'])->name('blog.category');
Route::get('publications/{post}', [BlogController::class, 'show'])->name('blog.show');

Route::post('demande-de-devis', [QuoteRequestController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('quote.store');
Route::get('merci', [PageController::class, 'thanks'])->name('thanks');

Route::get('mentions-legales', [PageController::class, 'legal'])->name('legal');
Route::get('politique-de-confidentialite', [PageController::class, 'privacy'])->name('privacy');

Route::get('sitemap.xml', [PageController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [PageController::class, 'robots'])->name('robots');

// Pages des pôles (adresse définie au back-office) — à garder EN DERNIER.
// Exclut /admin et /up pour ne pas masquer le back-office ni le contrôle de santé.
Route::get('{poleSlug}', [PageController::class, 'pole'])
    ->where('poleSlug', '(?!admin$|up$)[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('pole.show');
