<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\FollowUpController;
use App\Http\Controllers\Admin\PageContentController;
use App\Http\Controllers\Admin\PoleController;
use App\Http\Controllers\Admin\PostCategoryController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\QuoteRequestController;
use App\Http\Controllers\Admin\RegistrationController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\TrainingController;
use App\Http\Controllers\Admin\TrainingSessionController;
use App\Http\Controllers\Admin\VisibilityController;
use Illuminate\Support\Facades\Route;

/*
| Back-office (préfixe /admin). Pas d'inscription : les comptes sont créés
| avec la commande « php artisan eden:admin ».
*/

Route::middleware('guest')->group(function () {
    Route::get('connexion', [AuthController::class, 'create'])->name('login');
    Route::post('connexion', [AuthController::class, 'store'])->name('admin.login.store');
});

// « auth.session » : permet de déconnecter les autres appareils (changement de mot de passe)
Route::middleware(['auth', 'auth.session'])->name('admin.')->group(function () {
    Route::post('deconnexion', [AuthController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('demandes', [QuoteRequestController::class, 'index'])->name('quotes.index');
    Route::get('demandes/{quote}', [QuoteRequestController::class, 'show'])->name('quotes.show');
    Route::patch('demandes/{quote}', [QuoteRequestController::class, 'update'])->name('quotes.update');
    Route::patch('demandes/{quote}/statut', [QuoteRequestController::class, 'status'])->name('quotes.status');
    Route::delete('demandes/{quote}', [QuoteRequestController::class, 'destroy'])->name('quotes.destroy');

    // Suivi commun (notes, relance, messages) des demandes et des inscriptions
    Route::prefix('suivi/{type}/{id}')->whereIn('type', ['demandes', 'inscriptions'])->whereNumber('id')
        ->name('follow-up.')->controller(FollowUpController::class)->group(function () {
            Route::post('notes', 'note')->name('note');
            Route::delete('notes/{activity}', 'destroyNote')->name('note.destroy');
            Route::put('relance', 'remind')->name('remind');
            Route::delete('relance', 'done')->name('done');
            Route::post('message', 'message')->name('message');
        });

    Route::resource('formations', TrainingController::class)->except('show')
        ->parameters(['formations' => 'training'])->names('trainings');
    Route::post('formations/{training}/sessions', [TrainingSessionController::class, 'store'])->name('sessions.store');
    Route::put('sessions/{session}', [TrainingSessionController::class, 'update'])->name('sessions.update');
    Route::delete('sessions/{session}', [TrainingSessionController::class, 'destroy'])->name('sessions.destroy');
    Route::get('sessions/{session}/participants.csv', [TrainingSessionController::class, 'export'])->name('sessions.export');

    Route::get('inscriptions', [RegistrationController::class, 'index'])->name('registrations.index');
    Route::get('inscriptions/{registration}', [RegistrationController::class, 'show'])->name('registrations.show');
    Route::patch('inscriptions/{registration}', [RegistrationController::class, 'update'])->name('registrations.update');
    Route::patch('inscriptions/{registration}/statut', [RegistrationController::class, 'status'])->name('registrations.status');
    Route::delete('inscriptions/{registration}', [RegistrationController::class, 'destroy'])->name('registrations.destroy');

    // Interrupteur « En ligne / Masqué » depuis les listes
    Route::patch('visibilite/{type}/{id}', VisibilityController::class)
        ->whereIn('type', array_keys(VisibilityController::TYPES))->whereNumber('id')->name('visibility');

    Route::resource('poles', PoleController::class)->except('show')->names('poles');

    Route::get('pages', [PageContentController::class, 'index'])->name('pages.index');
    Route::get('pages/{page}', [PageContentController::class, 'edit'])->name('pages.edit');
    Route::put('pages/{page}', [PageContentController::class, 'update'])->name('pages.update');

    Route::get('publications/categories', [PostCategoryController::class, 'index'])->name('post-categories.index');
    Route::post('publications/categories', [PostCategoryController::class, 'store'])->name('post-categories.store');
    Route::put('publications/categories/{category:id}', [PostCategoryController::class, 'update'])->name('post-categories.update');
    Route::delete('publications/categories/{category:id}', [PostCategoryController::class, 'destroy'])->name('post-categories.destroy');
    Route::resource('publications', PostController::class)->except('show')
        ->parameters(['publications' => 'post'])->names('posts');

    Route::resource('realisations', ProjectController::class)->except('show')
        ->parameters(['realisations' => 'project'])->names('projects');
    Route::resource('temoignages', TestimonialController::class)->except('show')
        ->parameters(['temoignages' => 'testimonial'])->names('testimonials');
    Route::resource('faq', FaqController::class)->except('show')
        ->parameters(['faq' => 'faq'])->names('faqs');

    Route::get('parametres', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('parametres', [SettingController::class, 'update'])->name('settings.update');

    Route::get('mon-compte', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('mon-compte', [AccountController::class, 'update'])->name('account.update');
    Route::put('mon-compte/mot-de-passe', [AccountController::class, 'password'])->name('account.password');
    Route::post('mon-compte/deconnecter-appareils', [AccountController::class, 'logoutOthers'])->name('account.logout-others');
});
