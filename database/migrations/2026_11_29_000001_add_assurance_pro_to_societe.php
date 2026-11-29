<?php

use App\Models\Societe;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Professional insurance (e.g. assurance décennale) printed on quotes and invoices (2026-11-29). Additive, nullable. */
return new class extends Migration
{
    public function up(): void
    {
        $table = (new Societe())->getTable();
        if (! Schema::hasColumn($table, 'assurance_pro')) {
            Schema::table($table, fn (Blueprint $t) => $t->string('assurance_pro', 500)->nullable());
        }
    }

    public function down(): void
    {
        Schema::table((new Societe())->getTable(), fn (Blueprint $t) => $t->dropColumn('assurance_pro'));
    }
};
