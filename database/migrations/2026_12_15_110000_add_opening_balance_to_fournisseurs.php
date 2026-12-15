<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// What we already owed a supplier before using the app (2026-12-15), like the opening balance of a customer.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fournisseurs', function (Blueprint $t) {
            $t->decimal('solde_ouverture', 14, 2)->default(0);
            $t->date('solde_ouverture_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('fournisseurs', fn (Blueprint $t) => $t->dropColumn(['solde_ouverture', 'solde_ouverture_date']));
    }
};
