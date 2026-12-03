<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Length / width of products sold by the linear or square metre, and the same on sales document lines (2026-12-03).
return new class extends Migration
{
    private const LINES = ['devis_items', 'bon_livraison_items', 'facture_items'];

    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->decimal('longueur', 10, 3)->nullable();
            $t->decimal('largeur', 10, 3)->nullable();
        });
        foreach (self::LINES as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->decimal('nombre', 10, 2)->nullable();
                $t->decimal('longueur', 10, 3)->nullable();
                $t->decimal('largeur', 10, 3)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['longueur', 'largeur']));
        foreach (self::LINES as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['nombre', 'longueur', 'largeur']));
        }
    }
};
