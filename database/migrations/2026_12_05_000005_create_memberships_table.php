<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adhésion : le lien entre une personne et un groupe, AVEC son rôle (RM-18).
 * Le rôle n'est pas sur la personne : on peut être présidente du groupe A
 * et simple membre du groupe B.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20); // president, tresorier, membre (App\Enums\Role)
            $table->unsignedSmallInteger('shares')->default(1); // nombre de mains (RM-01)
            $table->boolean('active')->default(true);
            // Jeton du lien personnel du membre (lot suivant), stocké haché.
            $table->string('access_token', 64)->nullable()->unique();
            $table->timestamps();

            // Une personne n'a qu'une adhésion par groupe (specs 4.3).
            $table->unique(['group_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('memberships');
    }
};
