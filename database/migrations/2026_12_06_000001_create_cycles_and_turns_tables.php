<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cycles et tours d'une tontine rotative (F-07, RM-05 à RM-07).
 *
 * Un cycle = un tour complet : chaque main reçoit la cagnotte exactement une fois.
 * Un membre à deux mains a donc deux lignes dans "turns".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number'); // 1er cycle, 2e cycle...
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->unique(['group_id', 'number']);
        });

        Schema::create('turns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cycle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('membership_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('position'); // 1 = premier à recevoir la cagnotte
            $table->date('due_on');              // date prévue du versement
            $table->timestamp('paid_out_at')->nullable();
            $table->timestamps();

            $table->unique(['cycle_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('turns');
        Schema::dropIfExists('cycles');
    }
};
