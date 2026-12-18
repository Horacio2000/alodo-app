<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot 11 : lancer Alodo sans budget SMS.
 *
 * - otp_codes : on retient par quel canal le code est parti (WhatsApp, e-mail ou SMS),
 *   et, pour l'e-mail, l'empreinte du « lien magique » qui connecte en un clic.
 * - sms_messages : chaque SMS envoyé (pour compter le quota et le plafond du mois).
 * - sms_credits : les packs de SMS achetés par un groupe.
 * - push_subscriptions : les téléphones qui ont accepté les notifications (PWA).
 * - notifications : les notifications affichées dans l'app (table standard de Laravel).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('otp_codes', function (Blueprint $table) {
            // "whatsapp", "email" ou "sms". Les anciens codes étaient tous des SMS.
            $table->string('channel', 10)->default('sms')->after('phone');
            $table->string('link_token_hash')->nullable()->after('code_hash');
        });

        Schema::create('sms_messages', function (Blueprint $table) {
            $table->id();
            // null = SMS payé par Alodo (code de connexion de secours).
            $table->foreignId('group_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('phone', 20);
            $table->string('purpose', 20); // "connexion" ou "rappel"
            // D'où vient le SMS : "inclus" (quota du mois), "pack" (crédits achetés) ou "plateforme".
            $table->string('source', 12);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['group_id', 'created_at']);
            $table->index(['source', 'created_at']);
        });

        Schema::create('sms_credits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('credits');
            $table->unsignedInteger('amount_fcfa');
            $table->string('reference', 40)->unique();
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // L'adresse fournie par le navigateur (Google, Mozilla, Apple…) : unique par appareil.
            $table->string('endpoint', 500)->unique();
            $table->string('public_key');
            $table->string('auth_token');
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('push_subscriptions');
        Schema::dropIfExists('sms_credits');
        Schema::dropIfExists('sms_messages');
        Schema::table('otp_codes', function (Blueprint $table) {
            $table->dropColumn(['channel', 'link_token_hash']);
        });
    }
};
