<?php

namespace App\Providers;

use App\Services\Sms\LogSmsSender;
use App\Services\Sms\SmsSender;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Branchements : quand une classe demande un SmsSender, Laravel lui donne
     * un LogSmsSender. Pour passer à un vrai fournisseur, on ne change que cette ligne.
     */
    public function register(): void
    {
        $this->app->bind(SmsSender::class, LogSmsSender::class);
    }

    public function boot(): void
    {
        // Adresses en français : /mutuelles/nouvelle et /mutuelles/3/modifier
        // au lieu de /mutuelles/create et /mutuelles/3/edit.
        Route::resourceVerbs([
            'create' => 'nouvelle',
            'edit' => 'modifier',
        ]);
    }
}
