<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Ma Société: till tickets sent to a Bluetooth/USB thermal printer on Android (null = off, else paper width 58 or 80 mm). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('societe', fn (Blueprint $t) => $t->string('ticket_bluetooth', 2)->nullable());
    }

    public function down(): void
    {
        Schema::table('societe', fn (Blueprint $t) => $t->dropColumn('ticket_bluetooth'));
    }
};
