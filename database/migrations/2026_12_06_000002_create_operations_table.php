<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le journal d'opérations (specs, section 4) : le cœur financier d'Alodo.
 *
 * Chaque mouvement d'argent est UNE ligne qu'on ne modifie et ne supprime jamais (NF-13).
 * Il n'y a AUCUNE colonne "solde" : un solde se calcule toujours à partir de ces lignes (RM-04).
 * Une erreur se corrige par une ligne "annulation" qui pointe vers l'opération fautive (reverses_id).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->restrictOnDelete();
            $table->foreignId('membership_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('turn_id')->nullable()->constrained()->restrictOnDelete();
            // cotisation, annulation (puis penalite, versement, commission... aux lots suivants)
            $table->string('type', 30);
            // Toujours positif et entier (RM-03) ; le "type" dit dans quel sens va l'argent.
            $table->unsignedBigInteger('amount_fcfa');
            // Date réelle du paiement, saisie par le trésorier (souvent : rattrapage du cahier).
            $table->date('paid_on');
            // Première échéance couverte par ce paiement (la plus ancienne non réglée, RM-02).
            $table->date('period_due_on')->nullable();
            $table->string('method', 20)->nullable(); // especes, momo_hors_app, momo_app
            $table->foreignId('reverses_id')->nullable()->unique()->constrained('operations')->restrictOnDelete();
            $table->text('note')->nullable();
            // Identifiant unique généré côté formulaire : un double clic ne crée pas deux paiements.
            $table->uuid('client_uuid')->unique();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['group_id', 'membership_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operations');
    }
};
