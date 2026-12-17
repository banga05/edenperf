<?php

use App\Http\Controllers\BlogController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\DownloadController;
use App\Http\Controllers\EstimateController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\QuoteRequestController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\TrainingController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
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

Route::get('modeles-gratuits', [DownloadController::class, 'index'])->name('downloads.index');
Route::get('modeles-gratuits/{download}', [DownloadController::class, 'show'])->name('downloads.show');
Route::post('modeles-gratuits/{download}', [DownloadController::class, 'request'])
    ->middleware('throttle:10,1')->name('downloads.request');
Route::get('modeles-gratuits/fichier/{download:id}/{lead}', [DownloadController::class, 'file'])
    ->whereNumber(['download', 'lead'])->middleware('signed')->name('downloads.file');

// Devis PDF : page client signée (consulter, télécharger, accepter / refuser)
Route::middleware('signed')->group(function () {
    Route::get('devis/{estimate:number}', [EstimateController::class, 'show'])->name('estimates.show');
    Route::get('devis/{estimate:number}/pdf', [EstimateController::class, 'pdf'])->name('estimates.pdf');
    Route::post('devis/{estimate:number}/accepter', [EstimateController::class, 'accept'])->name('estimates.accept')->middleware('throttle:10,1');
    Route::post('devis/{estimate:number}/refuser', [EstimateController::class, 'refuse'])->name('estimates.refuse')->middleware('throttle:10,1');
});

// Facture : PDF par lien signé (envoyé au client par WhatsApp)
Route::get('facture/{invoice:number}/pdf', [InvoiceController::class, 'pdf'])->where('invoice', 'FAC-[0-9]{4}-[0-9]{4,}')->name('invoices.pdf')->middleware('signed');

// Attestations de formation : vérification publique par numéro, PDF par lien signé
Route::get('attestation/{number}', [CertificateController::class, 'verify'])->where('number', 'ATT-[0-9]{4}-[A-Za-z0-9]{6}')->name('certificates.verify')->middleware('throttle:30,1');
Route::get('attestation/{number}/pdf', [CertificateController::class, 'pdf'])->where('number', 'ATT-[0-9]{4}-[A-Z0-9]{6}')->name('certificates.pdf')->middleware('signed');

// Avis client : lien personnel signé (formulaire + envoi)
Route::get('avis/{type}/{id}', [ReviewController::class, 'create'])->whereIn('type', ['formation', 'projet'])->whereNumber('id')
    ->name('reviews.create')->middleware('signed');
Route::post('avis/{type}/{id}', [ReviewController::class, 'store'])->whereIn('type', ['formation', 'projet'])->whereNumber('id')
    ->name('reviews.store')->middleware(['signed', 'throttle:10,1']);

// Modèles payants : commande, suivi (lien signé), paiement en ligne, fichier
Route::post('modeles-gratuits/{download}/commander', [OrderController::class, 'store'])
    ->name('orders.store')->middleware('throttle:10,1');
Route::get('commande/{order}', [OrderController::class, 'show'])->name('orders.show'); // signature vérifiée dans le contrôleur
Route::post('commande/{order}/payer', [OrderController::class, 'pay'])->name('orders.pay')->middleware(['signed', 'throttle:10,1']);
Route::get('commande/{order}/fichier', [OrderController::class, 'file'])->name('orders.file')->middleware('signed');
Route::post('paiement/paytech/ipn', [OrderController::class, 'paytechIpn'])->name('payments.paytech.ipn')
    ->withoutMiddleware([VerifyCsrfToken::class, ValidateCsrfToken::class]);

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
