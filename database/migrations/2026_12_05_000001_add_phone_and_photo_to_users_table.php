<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Alodo identifie une personne par son numéro de téléphone (specs, section 4 ; RM-17).
 * La connexion se fait par code SMS : plus besoin de mot de passe ni d'e-mail obligatoire.
 *
 * On ajoute une NOUVELLE migration au lieu de modifier celle de Laravel :
 * c'est la bonne habitude, car une migration déjà exécutée (sur ton PC ou plus tard
 * sur le serveur) n'est jamais rejouée.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->unique()->after('name');
            $table->timestamp('phone_verified_at')->nullable()->after('phone');
            $table->string('photo_path')->nullable()->after('phone_verified_at');
        });

        Schema::table('users', function (Blueprint $table) {
            // L'e-mail devient facultatif (utile plus tard pour les factures, V2).
            $table->string('email')->nullable()->change();
            $table->dropColumn(['password', 'email_verified_at']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->dropUnique(['phone']);
            $table->dropColumn(['phone', 'phone_verified_at', 'photo_path']);
        });
    }
};
