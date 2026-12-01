<?php

use App\Http\Controllers\PageController;
use App\Http\Controllers\QuoteRequestController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');

// Une page par pôle (URL lisible définie dans config/eden.php)
foreach (config('eden.poles') as $key => $pole) {
    Route::get($pole['slug'], [PageController::class, 'pole'])
        ->defaults('key', $key)
        ->name('pole.'.$key);
}

Route::get('realisations', [PageController::class, 'projects'])->name('projects');
Route::get('realisations/{project}', [PageController::class, 'project'])->name('projects.show');
Route::get('contact', [PageController::class, 'contact'])->name('contact');

Route::post('demande-de-devis', [QuoteRequestController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('quote.store');
Route::get('merci', [PageController::class, 'thanks'])->name('thanks');

Route::get('mentions-legales', [PageController::class, 'legal'])->name('legal');
Route::get('politique-de-confidentialite', [PageController::class, 'privacy'])->name('privacy');

Route::get('sitemap.xml', [PageController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [PageController::class, 'robots'])->name('robots');
