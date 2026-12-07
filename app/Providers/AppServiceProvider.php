<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\SimulationGateway;
use App\Services\Sms\LogSmsSender;
use App\Services\Sms\SmsSender;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use LogicException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Branchements : quand une classe demande un SmsSender, Laravel lui donne
     * un LogSmsSender. Pour passer à un vrai fournisseur, on ne change que cette ligne.
     */
    public function register(): void
    {
        $this->app->bind(SmsSender::class, LogSmsSender::class);

        // L'agrégateur qui encaisse l'abonnement (F-21), choisi par PAYMENT_GATEWAY dans .env.
        $this->app->bind(PaymentGateway::class, fn () => match (config('alodo.subscription.gateway')) {
            'simulation' => new SimulationGateway,
            default => throw new LogicException('Agrégateur de paiement inconnu : '.config('alodo.subscription.gateway')),
        });
    }

    public function boot(): void
    {
        // F-22 : l'espace d'administration de la plateforme. Utilisé par ->middleware('can:admin').
        Gate::define('admin', fn (User $user) => $user->is_admin && ! $user->isSuspended());

        // Adresses en français : /mutuelles/nouvelle et /mutuelles/3/modifier
        // au lieu de /mutuelles/create et /mutuelles/3/edit.
        Route::resourceVerbs([
            'create' => 'nouvelle',
            'edit' => 'modifier',
        ]);
    }
}
