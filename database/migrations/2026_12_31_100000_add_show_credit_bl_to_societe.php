<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Ma Société: print the customer's credit on each delivery note. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('societe', fn (Blueprint $t) => $t->boolean('show_credit_bl')->default(false));
    }

    public function down(): void
    {
        Schema::table('societe', fn (Blueprint $t) => $t->dropColumn('show_credit_bl'));
    }
};
