<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot 9 : paiement par FedaPay et gestion des abonnements à la main par l'administrateur.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            // L'identifiant de la transaction CHEZ FedaPay : c'est lui qu'on lui redemande pour vérifier le statut,
            // et lui que FedaPay nous renvoie dans ses webhooks.
            $table->string('provider_transaction_id', 60)->nullable()->index();
            // Note libre de l'administrateur (« payé en espèces », « offert pour le pilote »…).
            $table->string('note', 500)->nullable();
            // Désactivation par l'administrateur : on ne supprime pas la ligne, on la marque « annulee ».
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('cancellation_reason', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropColumn(['provider_transaction_id', 'note', 'cancelled_at', 'cancellation_reason']);
        });
    }
};
