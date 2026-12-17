<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CertificateController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DownloadController;
use App\Http\Controllers\Admin\EstimateController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\FollowUpController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PageContentController;
use App\Http\Controllers\Admin\PasswordController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\PoleController;
use App\Http\Controllers\Admin\PostCategoryController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\QuoteRequestController;
use App\Http\Controllers\Admin\RegistrationController;
use App\Http\Controllers\Admin\ReviewRequestController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StatsController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\TrainingController;
use App\Http\Controllers\Admin\TrainingSessionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VisibilityController;
use Illuminate\Support\Facades\Route;

/*
| Back-office (préfixe /admin). Pas d'inscription publique : les comptes sont créés par invitation
| (Utilisateurs) ou avec la commande « php artisan eden:admin ».
| Chaque adresse est protégée par une permission (catalogue : App\Support\PermissionCatalog) ;
| l'Administrateur passe toujours.
*/

Route::middleware('guest')->group(function () {
    Route::get('connexion', [AuthController::class, 'create'])->name('login');
    Route::post('connexion', [AuthController::class, 'store'])->name('admin.login.store');

    // Mot de passe oublié + choix du mot de passe (aussi pour les invitations)
    Route::get('mot-de-passe-oublie', [PasswordController::class, 'request'])->name('admin.password.request');
    Route::post('mot-de-passe-oublie', [PasswordController::class, 'email'])->middleware('throttle:5,1')->name('admin.password.email');
    Route::get('nouveau-mot-de-passe/{token}', [PasswordController::class, 'edit'])->name('admin.password.reset');
    Route::post('nouveau-mot-de-passe', [PasswordController::class, 'update'])->middleware('throttle:10,1')->name('admin.password.update');
});

// « auth.session » : permet de déconnecter les autres appareils ; « active » : compte désactivé = déconnecté
Route::middleware(['auth', 'auth.session', 'active'])->name('admin.')->group(function () {
    Route::post('deconnexion', [AuthController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    // Suivi commun (notes, relance, messages) — permission « …-traiter » vérifiée selon le type
    Route::prefix('suivi/{type}/{id}')->whereIn('type', ['demandes', 'inscriptions'])->whereNumber('id')
        ->name('follow-up.')->controller(FollowUpController::class)->group(function () {
            Route::post('notes', 'note')->name('note');
            Route::delete('notes/{activity}', 'destroyNote')->name('note.destroy');
            Route::put('relance', 'remind')->name('remind');
            Route::delete('relance', 'done')->name('done');
            Route::post('message', 'message')->name('message');
        });

    // Interrupteur « En ligne / Masqué » depuis les listes — permission vérifiée selon le type
    Route::patch('visibilite/{type}/{id}', VisibilityController::class)
        ->whereIn('type', array_keys(VisibilityController::TYPES))->whereNumber('id')->name('visibility');

    // ── Demandes de devis ──
    Route::get('demandes', [QuoteRequestController::class, 'index'])->name('quotes.index')->middleware('can:devis-voir');
    Route::get('demandes/{quote}', [QuoteRequestController::class, 'show'])->name('quotes.show')->middleware('can:devis-voir');
    Route::patch('demandes/{quote}', [QuoteRequestController::class, 'update'])->name('quotes.update')->middleware('can:devis-traiter');
    Route::patch('demandes/{quote}/statut', [QuoteRequestController::class, 'status'])->name('quotes.status')->middleware('can:devis-traiter');
    Route::get('demandes/{quote}/devis/nouveau', [EstimateController::class, 'create'])->name('estimates.create')->middleware('can:devis-traiter');
    Route::post('demandes/{quote}/devis', [EstimateController::class, 'store'])->name('estimates.store')->middleware('can:devis-traiter');
    Route::get('devis/{estimate:id}/modifier', [EstimateController::class, 'edit'])->name('estimates.edit')->middleware('can:devis-traiter');
    Route::put('devis/{estimate:id}', [EstimateController::class, 'update'])->name('estimates.update')->middleware('can:devis-traiter');
    Route::delete('devis/{estimate:id}', [EstimateController::class, 'destroy'])->name('estimates.destroy')->middleware('can:devis-traiter');
    Route::get('devis/{estimate:id}/pdf', [EstimateController::class, 'pdf'])->name('estimates.pdf')->middleware('can:devis-voir');
    Route::post('devis/{estimate:id}/envoyer', [EstimateController::class, 'send'])->name('estimates.send')->middleware(['can:devis-traiter', 'throttle:20,1']);

    // Factures des projets
    Route::get('factures', [InvoiceController::class, 'index'])->name('invoices.index')->middleware('can:devis-voir');
    Route::get('demandes/{quote}/factures/nouvelle', [InvoiceController::class, 'create'])->name('invoices.create')->middleware('can:devis-traiter');
    Route::post('demandes/{quote}/factures', [InvoiceController::class, 'store'])->name('invoices.store')->middleware('can:devis-traiter');
    Route::get('factures/{invoice}/modifier', [InvoiceController::class, 'edit'])->name('invoices.edit')->middleware('can:devis-traiter');
    Route::put('factures/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update')->middleware('can:devis-traiter');
    Route::delete('factures/{invoice}', [InvoiceController::class, 'destroy'])->name('invoices.destroy')->middleware('can:devis-traiter');
    Route::get('factures/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf')->middleware('can:devis-voir');
    Route::post('factures/{invoice}/envoyer', [InvoiceController::class, 'send'])->name('invoices.send')->middleware(['can:devis-traiter', 'throttle:20,1']);
    Route::post('factures/{invoice}/paiements', [InvoiceController::class, 'pay'])->name('invoices.pay')->middleware('can:devis-traiter');
    Route::delete('factures/paiements/{payment}', [InvoiceController::class, 'unpay'])->name('invoices.unpay')->middleware('can:devis-traiter');
    Route::post('factures/{invoice}/annuler', [InvoiceController::class, 'cancel'])->name('invoices.cancel')->middleware('can:devis-traiter');
    Route::patch('demandes/{quote}/montant', [QuoteRequestController::class, 'amount'])->name('quotes.amount')->middleware('can:devis-traiter');
    Route::get('statistiques', StatsController::class)->name('stats');

    // ── Commandes (modèles payants) ──
    Route::get('commandes', [OrderController::class, 'index'])->name('orders.index')->middleware('can:commandes-voir');
    // Droits vérifiés dans le contrôleur : commandes-gerer, ou inscriptions-traiter pour le paiement d'une inscription
    Route::post('commandes/{order:id}/paye', [OrderController::class, 'paid'])->name('orders.paid');
    Route::post('commandes/{order:id}/renvoyer', [OrderController::class, 'resend'])->name('orders.resend')->middleware('throttle:10,1');
    Route::post('commandes/{order:id}/annuler', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('avis/{type}/{id}/demander', ReviewRequestController::class)->whereIn('type', ['formation', 'projet'])->whereNumber('id')
        ->name('reviews.request')->middleware('throttle:20,1'); // droits vérifiés dans le contrôleur
    Route::post('inscriptions/{registration}/paiement', [OrderController::class, 'forRegistration'])->name('registrations.payment')->middleware('can:inscriptions-traiter');
    Route::delete('demandes/{quote}', [QuoteRequestController::class, 'destroy'])->name('quotes.destroy')->middleware('can:devis-supprimer');

    // ── Inscriptions ──
    Route::get('inscriptions', [RegistrationController::class, 'index'])->name('registrations.index')->middleware('can:inscriptions-voir');
    Route::get('inscriptions/{registration}', [RegistrationController::class, 'show'])->name('registrations.show')->middleware('can:inscriptions-voir');
    Route::patch('inscriptions/{registration}', [RegistrationController::class, 'update'])->name('registrations.update')->middleware('can:inscriptions-traiter');
    Route::patch('inscriptions/{registration}/statut', [RegistrationController::class, 'status'])->name('registrations.status')->middleware('can:inscriptions-traiter');
    Route::delete('inscriptions/{registration}', [RegistrationController::class, 'destroy'])->name('registrations.destroy')->middleware('can:inscriptions-supprimer');
    Route::get('inscriptions/{registration}/attestation', [CertificateController::class, 'pdf'])->name('certificates.pdf')->middleware('can:inscriptions-voir');
    Route::post('inscriptions/{registration}/attestation', [CertificateController::class, 'send'])->name('certificates.send')->middleware(['can:inscriptions-traiter', 'throttle:20,1']);
    Route::post('sessions/{session}/attestations', [CertificateController::class, 'session'])->name('certificates.session')->middleware(['can:inscriptions-traiter', 'throttle:5,1']);
    Route::get('sessions/{session}/participants.csv', [TrainingSessionController::class, 'export'])->name('sessions.export')->middleware('can:inscriptions-exporter');

    // ── Formations ──
    Route::resource('formations', TrainingController::class)->except('show')
        ->parameters(['formations' => 'training'])->names('trainings')
        ->middlewareFor(['index', 'edit'], 'can:formations-voir')
        ->middlewareFor(['create', 'store', 'update'], 'can:formations-gerer')
        ->middlewareFor('destroy', 'can:formations-supprimer');
    Route::post('formations/{training}/sessions', [TrainingSessionController::class, 'store'])->name('sessions.store')->middleware('can:formations-gerer');
    Route::put('sessions/{session}', [TrainingSessionController::class, 'update'])->name('sessions.update')->middleware('can:formations-gerer');
    Route::delete('sessions/{session}', [TrainingSessionController::class, 'destroy'])->name('sessions.destroy')->middleware('can:formations-supprimer');

    // ── Publications ──
    Route::middleware('can:publications-gerer')->group(function () {
        Route::get('publications/categories', [PostCategoryController::class, 'index'])->name('post-categories.index');
        Route::post('publications/categories', [PostCategoryController::class, 'store'])->name('post-categories.store');
        Route::put('publications/categories/{category:id}', [PostCategoryController::class, 'update'])->name('post-categories.update');
        Route::delete('publications/categories/{category:id}', [PostCategoryController::class, 'destroy'])->name('post-categories.destroy');
    });
    Route::resource('publications', PostController::class)->except('show')
        ->parameters(['publications' => 'post'])->names('posts')
        ->middlewareFor(['index', 'edit'], 'can:publications-voir')
        ->middlewareFor(['create', 'store', 'update'], 'can:publications-gerer')
        ->middlewareFor('destroy', 'can:publications-supprimer');

    // ── Contenu du site ──
    Route::middleware('can:pages-gerer')->group(function () {
        Route::get('pages', [PageContentController::class, 'index'])->name('pages.index');
        Route::get('pages/{page}', [PageContentController::class, 'edit'])->name('pages.edit');
        Route::put('pages/{page}', [PageContentController::class, 'update'])->name('pages.update');
    });
    Route::resource('poles', PoleController::class)->except('show')->names('poles')->middleware('can:poles-gerer');
    Route::resource('realisations', ProjectController::class)->except('show')
        ->parameters(['realisations' => 'project'])->names('projects')->middleware('can:realisations-gerer');
    Route::resource('temoignages', TestimonialController::class)->except('show')
        ->parameters(['temoignages' => 'testimonial'])->names('testimonials')->middleware('can:temoignages-gerer');
    Route::get('modeles/{download}/fichier', [DownloadController::class, 'file'])->name('downloads.file')->middleware('can:modeles-gerer');
    Route::resource('modeles', DownloadController::class)->except('show')
        ->parameters(['modeles' => 'download'])->names('downloads')->middleware('can:modeles-gerer');
    // Médiathèque — choisir / envoyer une image depuis un texte : permission vérifiée dans le contrôleur
    Route::get('mediatheque', [MediaController::class, 'index'])->name('media.index')->middleware('can:mediatheque-gerer');
    Route::get('mediatheque/choisir', [MediaController::class, 'picker'])->name('media.picker');
    Route::post('mediatheque', [MediaController::class, 'store'])->name('media.store');
    Route::delete('mediatheque', [MediaController::class, 'destroy'])->name('media.destroy')->middleware('can:mediatheque-gerer');
    Route::resource('faq', FaqController::class)->except('show')
        ->parameters(['faq' => 'faq'])->names('faqs')->middleware('can:faq-gerer');

    // ── Paramètres ──
    Route::middleware('can:parametres-gerer')->group(function () {
        Route::get('parametres', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('parametres', [SettingController::class, 'update'])->name('settings.update');
    });

    // ── Utilisateurs ──
    Route::get('utilisateurs/export', [UserController::class, 'export'])->name('users.export')->middleware('can:utilisateurs-voir');
    Route::resource('utilisateurs', UserController::class)
        ->parameters(['utilisateurs' => 'user'])->names('users')
        ->middlewareFor(['index', 'show'], 'can:utilisateurs-voir')
        ->middlewareFor(['create', 'store', 'edit', 'update'], 'can:utilisateurs-gerer')
        ->middlewareFor('destroy', 'can:utilisateurs-supprimer');
    Route::middleware('can:utilisateurs-gerer')->group(function () {
        Route::post('utilisateurs/{user}/invitation', [UserController::class, 'invite'])->name('users.invite');
        Route::patch('utilisateurs/{user}/statut', [UserController::class, 'toggle'])->name('users.toggle');
    });

    // ── Rôles & permissions ──
    Route::resource('roles', RoleController::class)->except('show')->names('roles')
        ->middlewareFor('index', 'can:roles-voir')
        ->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], 'can:roles-gerer');
    Route::get('permissions', [PermissionController::class, 'index'])->name('permissions.index')->middleware('can:roles-voir');
    Route::put('permissions/{permission}', [PermissionController::class, 'update'])->name('permissions.update')->middleware('can:roles-gerer');

    // ── Journal d'activité ──
    Route::middleware('can:journal-voir')->group(function () {
        Route::get('journal', [AuditController::class, 'index'])->name('audit.index');
        Route::get('journal/export', [AuditController::class, 'export'])->name('audit.export');
    });

    // ── Notifications (cloche) : chacun les siennes ──
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('notifications/flux', [NotificationController::class, 'feed'])->name('notifications.feed');
    Route::get('notifications/{id}/ouvrir', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('notifications/tout-lu', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::put('notifications/reglages', [NotificationController::class, 'preferences'])->name('notifications.preferences');
    Route::delete('notifications/lues', [NotificationController::class, 'clear'])->name('notifications.clear');
    Route::delete('notifications/{id}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    // ── Mon compte (chacun) ──
    Route::get('mon-compte', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('mon-compte', [AccountController::class, 'update'])->name('account.update');
    Route::put('mon-compte/mot-de-passe', [AccountController::class, 'password'])->name('account.password');
    Route::post('mon-compte/deconnecter-appareils', [AccountController::class, 'logoutOthers'])->name('account.logout-others');
});
