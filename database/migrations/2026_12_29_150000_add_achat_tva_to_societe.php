<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Morocco: does a new supplier delivery note / purchase order start with « TVA » checked
        Schema::table('societe', function (Blueprint $table) {
            $table->boolean('achat_tva')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('societe', function (Blueprint $table) {
            $table->dropColumn('achat_tva');
        });
    }
};
