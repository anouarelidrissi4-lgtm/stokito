<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Customer order lines take pieces x length (x width) like the other documents (2026-12-10).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commande_client_items', function (Blueprint $t) {
            $t->decimal('nombre', 10, 2)->nullable();
            $t->decimal('longueur', 10, 3)->nullable();
            $t->decimal('largeur', 10, 3)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('commande_client_items', fn (Blueprint $t) => $t->dropColumn(['nombre', 'longueur', 'largeur']));
    }
};
