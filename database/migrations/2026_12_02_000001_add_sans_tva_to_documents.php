<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A document issued without VAT (the « TVA » box unchecked, 2026-12-02). Existing documents keep their VAT. */
return new class extends Migration
{
    private const MODELS = [\App\Models\Devis::class, \App\Models\Facture::class, \App\Models\BonLivraison::class, \App\Models\CommandeFournisseur::class];

    public function up(): void
    {
        foreach (self::MODELS as $model) {
            $table = (new $model)->getTable();
            if (! Schema::hasColumn($table, 'sans_tva')) {
                Schema::table($table, fn (Blueprint $t) => $t->boolean('sans_tva')->default(false));
            }
        }
    }

    public function down(): void
    {
        foreach (self::MODELS as $model) {
            Schema::table((new $model)->getTable(), fn (Blueprint $t) => $t->dropColumn('sans_tva'));
        }
    }
};
