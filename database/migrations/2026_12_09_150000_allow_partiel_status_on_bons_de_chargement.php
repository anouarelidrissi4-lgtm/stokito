<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The status "partiel" (partly loaded) is set by BonDeChargement::refreshStatus but was never allowed by the column: MySQL refused it (2026-12-09). */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE bons_de_chargement MODIFY status ENUM('preparation','partiel','charge','livre') NOT NULL DEFAULT 'preparation'");
        } else {
            Schema::table('bons_de_chargement', fn ($t) => $t->string('status')->default('preparation')->change());
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("UPDATE bons_de_chargement SET status = 'preparation' WHERE status = 'partiel'");
            DB::statement("ALTER TABLE bons_de_chargement MODIFY status ENUM('preparation','charge','livre') NOT NULL DEFAULT 'preparation'");
        }
    }
};
