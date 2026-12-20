<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot 12 : le code PIN à 6 chiffres, et la fin du SMS.
 *
 * - users.pin_hash : l'empreinte du code PIN (jamais le PIN lui-même), comme un mot de passe.
 * - users.pin_failed_attempts / pin_locked_until : 5 erreurs de suite bloquent le PIN 15 minutes.
 * - sms_messages et sms_credits (lot 11) sont supprimées : Alodo n'envoie plus de SMS.
 *   Elles étaient vides (aucun fournisseur SMS n'a jamais été branché).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('pin_hash')->nullable()->after('email');
            $table->timestamp('pin_set_at')->nullable()->after('pin_hash');
            $table->unsignedTinyInteger('pin_failed_attempts')->default(0)->after('pin_set_at');
            $table->timestamp('pin_locked_until')->nullable()->after('pin_failed_attempts');
        });

        Schema::dropIfExists('sms_messages');
        Schema::dropIfExists('sms_credits');
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['pin_hash', 'pin_set_at', 'pin_failed_attempts', 'pin_locked_until']);
        });

        // Les tables du lot 11, recréées vides si on revient en arrière.
        Schema::create('sms_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('phone', 20);
            $table->string('purpose', 20);
            $table->string('source', 20);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['group_id', 'created_at']);
            $table->index(['source', 'created_at']);
        });

        Schema::create('sms_credits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('credits');
            $table->unsignedBigInteger('amount_fcfa');
            $table->string('reference', 40)->unique();
            $table->string('note', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }
};
