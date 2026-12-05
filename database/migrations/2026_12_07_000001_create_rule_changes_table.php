<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Historique des règles d'un groupe (RM-20, RM-27) et lien entre opérations.
 *
 * rule_changes : une ligne par modification, jamais modifiée ensuite. Elle garde l'ancienne
 * et la nouvelle règle, l'auteur, et le tour à partir duquel la nouvelle règle s'applique
 * (cycle n° effective_cycle, tour n° effective_turn). Ainsi on sait toujours quelle commission
 * valait pour un tour donné, même des mois plus tard.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rule_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->restrictOnDelete();
            $table->string('rule', 50); // la règle modifiée, ex. "commission"
            $table->json('old_rules');
            $table->json('new_rules');
            $table->unsignedInteger('effective_cycle');
            $table->unsignedInteger('effective_turn');
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['group_id', 'rule']);
        });

        // Le supplément de commission payé avec une cotisation pointe vers elle :
        // annuler la cotisation annule aussi son supplément.
        Schema::table('operations', function (Blueprint $table) {
            $table->foreignId('related_id')->nullable()->after('reverses_id')->constrained('operations')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('operations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('related_id');
        });
        Schema::dropIfExists('rule_changes');
    }
};
