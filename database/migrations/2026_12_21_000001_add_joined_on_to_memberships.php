<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * QA-07 : date d'arrivée d'un membre ajouté EN COURS de cycle.
 * Vide (null) = membre depuis le début du groupe : c'est le cas de tous les membres existants.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('memberships', function (Blueprint $table) {
            $table->date('joined_on')->nullable()->after('active');
        });
    }

    public function down(): void
    {
        Schema::table('memberships', function (Blueprint $table) {
            $table->dropColumn('joined_on');
        });
    }
};
