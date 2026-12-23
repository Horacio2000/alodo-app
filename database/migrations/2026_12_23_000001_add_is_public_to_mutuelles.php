<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SEO : le créateur d'une Mutuelle choisit si sa page publique (/m/{slug}) peut apparaître sur Google.
 * false par défaut : les Mutuelles qui existent déjà restent hors de Google tant que leur créateur ne change rien.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mutuelles', function (Blueprint $table) {
            $table->boolean('is_public')->default(false)->after('rules_pdf_path');
        });
    }

    public function down(): void
    {
        Schema::table('mutuelles', function (Blueprint $table) {
            $table->dropColumn('is_public');
        });
    }
};
