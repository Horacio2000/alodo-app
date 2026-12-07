<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot 6 :
 * - abonnements des groupes (F-21, RM-21 : un abonnement par groupe) ;
 * - administrateur de la plateforme et suspension d'un compte (F-22).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('months');
            $table->unsignedInteger('amount_fcfa');
            // Numéro Mobile Money qui paie (pas forcément celui du président).
            $table->string('phone', 20);
            // en_attente → payee (ou echouee). Une ligne payée n'est jamais modifiée ensuite.
            $table->string('status', 20)->default('en_attente');
            // Notre référence, envoyée à l'agrégateur : elle sert à retrouver la ligne au retour du paiement.
            $table->string('reference', 60)->unique();
            $table->string('provider', 30);
            $table->date('starts_on')->nullable(); // remplies au paiement
            $table->date('ends_on')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['group_id', 'status', 'ends_on']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
            $table->timestamp('suspended_at')->nullable();
            $table->string('suspension_reason', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_admin', 'suspended_at', 'suspension_reason']);
        });
        Schema::dropIfExists('subscriptions');
    }
};
