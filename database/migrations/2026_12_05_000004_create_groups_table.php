<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Groupe : une tontine ou une association (specs, section 4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('groups', function (Blueprint $table) {
            $table->id();
            // RM-30 : rattachement facultatif à une seule Mutuelle.
            // restrictOnDelete : la base REFUSE de supprimer une Mutuelle qui a encore
            // des groupes (RM-33). Le code le vérifie aussi, mais la base est un filet de sécurité.
            $table->foreignId('mutuelle_id')->nullable()->constrained('mutuelles')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('type', 20); // rotative, epargne, association (App\Enums\GroupType)
            $table->unsignedBigInteger('amount_fcfa'); // entier : jamais de virgule (specs 4.1)
            $table->string('frequency', 20); // App\Enums\Frequency
            $table->date('starts_on');
            $table->json('rules'); // copie des valeurs du modèle, ajustables par le président
            $table->string('plan', 20)->default('gratuit');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('groups');
    }
};
