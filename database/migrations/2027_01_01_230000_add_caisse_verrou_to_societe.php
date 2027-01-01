<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** When the till locks itself: 0 never, 1/2/5 idle minutes, -1 after each ticket (2027-01-01). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('societe', fn (Blueprint $t) => $t->tinyInteger('caisse_verrou')->default(0));
    }

    public function down(): void
    {
        Schema::table('societe', fn (Blueprint $t) => $t->dropColumn('caisse_verrou'));
    }
};
