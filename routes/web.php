<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\VerifyCodeController;
use App\Http\Controllers\CommissionController;
use App\Http\Controllers\ContributionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\GroupMutuelleController;
use App\Http\Controllers\GroupRulesController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MemberSpaceController;
use App\Http\Controllers\MutuelleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PayoutController;
use App\Http\Controllers\PenaltyController;
use App\Http\Controllers\PinController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicMutuelleController;
use App\Http\Controllers\ReminderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SocialFundController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\SyncController;
use App\Http\Controllers\TurnController;
use App\Support\Site;
use Illuminate\Support\Facades\Route;

// Site vitrine (lot 10) : les pages publiques, en français et (structure prête) en fon.
// Chaque page de Site::PAGES devient une route : /tarifs et /fon/tarifs affichent la même vue.
foreach (Site::PAGES as $page => [$path]) {
    foreach (['fr' => '', 'fon' => 'fon'] as $locale => $prefix) {
        Route::get(trim($prefix.'/'.$path, '/') ?: '/', [SiteController::class, 'show'])
            ->defaults('page', $page)
            ->defaults('locale', $locale)
            // L'accueil en français garde son nom « home », déjà utilisé ailleurs dans l'application.
            ->name(match (true) {
                $locale === 'fr' && $page === 'accueil' => 'home',
                $locale === 'fr' => "site.{$page}",
                default => "site.fon.{$page}",
            });
    }
}
Route::post('/contact', [SiteController::class, 'contact'])->middleware('throttle:5,1')->name('site.contact.store');
Route::post('/fon/contact', [SiteController::class, 'contact'])->middleware('throttle:5,1')->defaults('locale', 'fon')->name('site.fon.contact.store');
Route::get('/sitemap.xml', [SiteController::class, 'sitemap'])->name('site.sitemap');
Route::get('/robots.txt', [SiteController::class, 'robots'])->name('site.robots');

// Page hors ligne (NF-05) : la même pour tout le monde, sans donnée personnelle.
// Le service worker la garde en cache ; elle lit les dernières données connues dans le téléphone.
Route::view('/hors-ligne', 'offline')->name('offline');

// Pages publiques d'une Mutuelle (RM-32) : accessibles sans compte.
Route::get('/m/{mutuelle:slug}', [PublicMutuelleController::class, 'show'])->name('mutuelles.public');
Route::get('/m/{mutuelle:slug}/reglement.pdf', [PublicMutuelleController::class, 'rulesPdf'])->name('mutuelles.public.rules');

// Espace membre par lien personnel (F-16) : le jeton du lien sert de clé, sans mot de passe.
Route::get('/a/{token}', [MemberSpaceController::class, 'show'])->middleware('throttle:30,1')->name('member-space.show');
Route::get('/a/{token}/recus/{operation}', [MemberSpaceController::class, 'receipt'])->middleware('throttle:30,1')->whereNumber('operation')->name('member-space.receipt');

// Inscription et connexion : réservées aux visiteurs non connectés ("guest").
// "throttle:10,1" = 10 envois de formulaire par minute au maximum (contre les robots).
Route::middleware('guest')->group(function () {
    Route::get('/inscription', [RegisterController::class, 'create'])->name('register');
    Route::post('/inscription', [RegisterController::class, 'store'])->middleware('throttle:10,1');

    // Lot 12 : connexion habituelle par numéro + code PIN. "throttle:10,1" limite aussi par adresse IP,
    // en plus du blocage du compte après 5 erreurs (PinService).
    Route::get('/connexion', [LoginController::class, 'create'])->name('login');
    Route::post('/connexion', [LoginController::class, 'store'])->middleware('throttle:10,1');

    // Recevoir un code par WhatsApp ou e-mail : première connexion ou PIN oublié (?oubli=1).
    Route::get('/connexion/code', [LoginController::class, 'createCode'])->name('login.code');
    Route::post('/connexion/code', [LoginController::class, 'storeCode'])->middleware('throttle:10,1');

    Route::get('/verification', [VerifyCodeController::class, 'show'])->name('verify.show');
    Route::post('/verification', [VerifyCodeController::class, 'store'])->middleware('throttle:10,1')->name('verify.store');
    Route::post('/verification/renvoyer', [VerifyCodeController::class, 'resend'])->middleware('throttle:3,1')->name('verify.resend');

    // Lot 11 : lien magique reçu par e-mail. "signed" refuse toute adresse modifiée ou expirée.
    Route::get('/connexion/lien/{otp}', [VerifyCodeController::class, 'showLink'])->whereNumber('otp')->middleware(['signed', 'throttle:10,1'])->name('login.link');
    Route::post('/connexion/lien', [VerifyCodeController::class, 'consumeLink'])->middleware('throttle:10,1')->name('login.link.consume');
});

// Tout le reste demande d'être connecté ("auth").
Route::middleware('auth')->group(function () {
    Route::post('/deconnexion', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/tableau-de-bord', DashboardController::class)->name('dashboard');
    // Lot 13 : fermer le conseil « Mutuelle » du tableau de bord.
    Route::post('/tableau-de-bord/conseil-mutuelle', [DashboardController::class, 'dismissMutuelleHint'])->name('dashboard.mutuelle-hint.dismiss');

    // Lot 11 : notifications dans l'app et sur le téléphone (PWA).
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/push', [NotificationController::class, 'subscribe'])->middleware('throttle:10,1')->name('notifications.push.subscribe');
    Route::delete('/notifications/push', [NotificationController::class, 'unsubscribe'])->name('notifications.push.unsubscribe');

    // Abonnement (F-21) : paiement simulé en développement (la page de l'agrégateur en production).
    Route::get('/abonnement/simulation/{reference}', [SubscriptionController::class, 'simulate'])->name('subscription.simulate');
    Route::post('/abonnement/simulation/{reference}', [SubscriptionController::class, 'confirm'])->name('subscription.confirm');
    // Retour depuis la page de paiement FedaPay (lot 9).
    Route::get('/abonnement/retour/{reference}', [SubscriptionController::class, 'return'])->name('subscription.return');

    // Administration de la plateforme (F-22) : réservée aux administrateurs (Gate "admin").
    Route::middleware('can:admin')->prefix('/admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/groupes', [AdminController::class, 'groups'])->name('groups');
        Route::get('/groupes/{group}', [AdminController::class, 'group'])->name('groups.show');
        Route::post('/groupes/{group}/abonnement', [AdminController::class, 'activateSubscription'])->name('groups.subscription.activate');
        Route::post('/groupes/{group}/abonnement/desactivation', [AdminController::class, 'deactivateSubscription'])->name('groups.subscription.deactivate');
        Route::get('/comptes', [AdminController::class, 'users'])->name('users');
        // Messages du formulaire Contact du site vitrine (lot 10).
        Route::get('/messages', [AdminController::class, 'messages'])->name('messages');
        Route::post('/messages/{message}/traite', [AdminController::class, 'markMessageHandled'])->name('messages.handled');
        Route::post('/comptes/{user}/suspension', [AdminController::class, 'suspend'])->name('users.suspend');
        Route::post('/comptes/{user}/reactivation', [AdminController::class, 'reactivate'])->name('users.reactivate');
    });

    // Envoi des cotisations saisies hors ligne (NF-06).
    Route::post('/sync/operations', [SyncController::class, 'store'])->middleware('throttle:30,1')->name('sync.operations');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');

    // Lot 12 : choisir ou changer son code PIN.
    Route::get('/profil/code-pin', [PinController::class, 'edit'])->name('pin.edit');
    Route::put('/profil/code-pin', [PinController::class, 'update'])->middleware('throttle:10,1')->name('pin.update');

    Route::resource('mutuelles', MutuelleController::class)->except('index');

    Route::get('/groupes/nouveau', [GroupController::class, 'create'])->name('groups.create');
    Route::post('/groupes', [GroupController::class, 'store'])->name('groups.store');
    Route::get('/groupes/{group}', [GroupController::class, 'show'])->name('groups.show');
    Route::put('/groupes/{group}/mutuelle', [GroupMutuelleController::class, 'update'])->name('groups.mutuelle.update');
    // Tout ce qui est "dans" un groupe. scopeBindings() vérifie que le membre ou l'opération
    // de l'adresse appartient bien à CE groupe : /groupes/1/membres/57 renvoie 404 si
    // l'adhésion 57 est dans un autre groupe (cloisonnement, specs section 6).
    Route::scopeBindings()->prefix('/groupes/{group}')->group(function () {
        Route::get('/membres/nouveau', [MemberController::class, 'create'])->name('members.create');
        Route::post('/membres', [MemberController::class, 'store'])->name('members.store');
        Route::get('/membres/{membership}', [MemberController::class, 'show'])->name('members.show');
        Route::put('/membres/{membership}', [MemberController::class, 'update'])->name('members.update');
        Route::patch('/membres/{membership}/statut', [MemberController::class, 'toggleActive'])->name('members.toggle');
        Route::post('/membres/{membership}/lien', [MemberController::class, 'sendLink'])->name('members.link.send');
        Route::delete('/membres/{membership}/lien', [MemberController::class, 'revokeLink'])->name('members.link.revoke');

        Route::get('/tours', [TurnController::class, 'edit'])->name('turns.edit');
        Route::post('/tours', [TurnController::class, 'store'])->name('turns.store');
        Route::post('/tours/echange', [TurnController::class, 'swap'])->name('turns.swap');

        Route::get('/cotisations/nouvelle', [ContributionController::class, 'create'])->name('contributions.create');
        Route::post('/cotisations', [ContributionController::class, 'store'])->name('contributions.store');
        Route::get('/operations/{operation}/recu', [ContributionController::class, 'receipt'])->name('operations.receipt');
        Route::post('/operations/{operation}/annulation', [ContributionController::class, 'cancel'])->name('operations.cancel');

        Route::get('/versement', [PayoutController::class, 'create'])->name('payouts.create');
        Route::post('/versement', [PayoutController::class, 'store'])->name('payouts.store');
        Route::get('/versements/{operation}', [PayoutController::class, 'receipt'])->name('payouts.receipt');

        Route::get('/bilan', [ReportController::class, 'show'])->name('reports.show');
        Route::get('/bilan.pdf', [ReportController::class, 'pdf'])->name('reports.pdf');

        Route::get('/commission', [CommissionController::class, 'edit'])->name('commission.edit');
        Route::put('/commission', [CommissionController::class, 'update'])->name('commission.update');

        Route::get('/regles', [GroupRulesController::class, 'edit'])->name('rules.edit');
        Route::put('/regles', [GroupRulesController::class, 'update'])->name('rules.update');

        Route::post('/membres/{membership}/penalites', [PenaltyController::class, 'store'])->name('penalties.store');
        Route::post('/penalites/{operation}/annulation', [PenaltyController::class, 'cancel'])->name('penalties.cancel');

        Route::get('/rappels', [ReminderController::class, 'index'])->name('reminders.index');

        Route::get('/caisse-sociale', [SocialFundController::class, 'show'])->name('social-fund.show');
        Route::post('/caisse-sociale/entrees', [SocialFundController::class, 'deposit'])->name('social-fund.deposit');
        Route::post('/caisse-sociale/contributions', [SocialFundController::class, 'contributions'])->name('social-fund.contributions');
        Route::post('/caisse-sociale/sorties', [SocialFundController::class, 'withdraw'])->name('social-fund.withdraw');
        Route::post('/caisse-sociale/{operation}/annulation', [SocialFundController::class, 'cancel'])->name('social-fund.cancel');

        Route::get('/journal', [AuditLogController::class, 'index'])->name('audit.index');

        Route::get('/abonnement', [SubscriptionController::class, 'show'])->name('subscription.show');
        Route::post('/abonnement', [SubscriptionController::class, 'store'])->name('subscription.store');
    });
});
