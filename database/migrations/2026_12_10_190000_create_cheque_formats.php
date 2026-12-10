<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Cheque layouts shared by the clients and checked by the owner (2026-12-10): positions only, never the photo. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cheque_formats', function (Blueprint $t) {
            $t->id();
            $t->string('banque', 100);
            $t->decimal('largeur', 5, 1);
            $t->decimal('hauteur', 5, 1);
            $t->json('champs');
            // en_attente (sent), valide (used by everybody), refuse, remplace (an older valid one), retire
            $t->string('statut', 12)->default('en_attente');
            $t->unsignedBigInteger('projet_source')->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->timestamp('valide_at')->nullable();
            $t->timestamps();
            $t->index(['banque', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cheque_formats');
    }
};
