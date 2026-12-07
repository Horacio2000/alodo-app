<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Messages envoyés par le formulaire « Contact » du site vitrine (lot 10).
 * L'équipe Alodo les lit dans /admin/messages et répond sur WhatsApp.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('phone', 30);       // numéro WhatsApp, au format international (+229...)
            $table->string('group_size', 20);  // tranche choisie dans la liste (ex. « 16-60 »)
            $table->text('message');
            $table->string('locale', 5)->default('fr');
            $table->timestamp('handled_at')->nullable(); // l'équipe a répondu
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
    }
};
