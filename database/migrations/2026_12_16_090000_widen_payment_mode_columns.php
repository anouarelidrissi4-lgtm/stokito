<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Payment modes (2026-12-16): the MySQL column was an enum of 4 values (especes, cheque, virement, carte), so saving
// « effet », « versement » or « transfert » failed with "Data truncated". A plain string takes every mode of SalesLists::MODES.
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }
        foreach (['reglements_clients', 'reglements_fournisseurs'] as $table) {
            DB::statement("ALTER TABLE {$table} MODIFY mode VARCHAR(20) NOT NULL DEFAULT 'especes'");
        }
    }

    public function down(): void
    {
        // kept as a string: narrowing it back to the old enum would truncate effet / versement / transfert rows
    }
};
