<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mutuelle : l'espace d'un responsable qui regroupe ses groupes (F-26, RM-29 à RM-33).
 * Elle ne contient AUCUNE donnée financière (RM-31) : pas de solde, pas de caisse.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutuelles', function (Blueprint $table) {
            $table->id();
            // RM-29 : la Mutuelle appartient à la personne qui la crée.
            $table->foreignId('owner_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 120);
            // Le slug sert d'adresse publique : /m/tontines-de-dantokpa
            $table->string('slug', 140)->unique();
            $table->text('description')->nullable();
            $table->string('banner_path')->nullable();
            $table->text('rules_text')->nullable();
            $table->string('rules_pdf_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutuelles');
    }
};
