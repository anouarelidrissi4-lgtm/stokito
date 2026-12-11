<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** 2026-12-11: RC and legal form, filled by « Chercher dans l'annuaire » (Morocco). */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['clients', 'fournisseurs'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->string('rc', 60)->nullable()->after('ice');
                $t->string('forme_juridique', 60)->nullable()->after('rc');
            });
        }
    }

    public function down(): void
    {
        foreach (['clients', 'fournisseurs'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['rc', 'forme_juridique']));
        }
    }
};
