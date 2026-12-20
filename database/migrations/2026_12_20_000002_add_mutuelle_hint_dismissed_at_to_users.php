<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot 13 : le conseil « Rassemblez vos groupes sous une Mutuelle » peut être fermé.
 * On retient la date de fermeture sur le compte (et pas dans un cookie) : fermé une fois,
 * il ne revient pas, même sur un autre téléphone.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('mutuelle_hint_dismissed_at')->nullable()->after('pin_locked_until');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('mutuelle_hint_dismissed_at');
        });
    }
};
