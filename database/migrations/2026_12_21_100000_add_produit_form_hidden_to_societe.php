<?php

use App\Support\ProductFormFields;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Per-company list of product-form fields to hide (2026-12-21). Companies that used « Formulaire simple » keep that look. */
    public function up(): void
    {
        Schema::table('societe', function (Blueprint $t) {
            $t->json('produit_form_hidden')->nullable();
        });

        $hidden = json_encode(ProductFormFields::hiddenFor(ProductFormFields::SIMPLE_SHOWN));
        DB::table('societe')->where('produit_form_simple', true)->update(['produit_form_hidden' => $hidden]);
    }

    public function down(): void
    {
        Schema::table('societe', function (Blueprint $t) {
            $t->dropColumn('produit_form_hidden');
        });
    }
};
