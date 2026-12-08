<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The price list a quote, delivery note or invoice was made with (2026-12-08). Older documents read « Normal ». */
return new class extends Migration
{
    private const TABLES = ['devis', 'bon_livraisons', 'factures'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            if (! Schema::hasColumn($name, 'tarif_gros')) {
                Schema::table($name, fn (Blueprint $t) => $t->boolean('tarif_gros')->default(false));
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $t) => $t->dropColumn('tarif_gros'));
        }
    }
};
