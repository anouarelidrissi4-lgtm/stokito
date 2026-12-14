<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Who created each document (2026-12-14): the admin sees which of his users made a quote, an invoice, a payment...
return new class extends Migration
{
    public function up(): void
    {
        foreach (\App\Support\Createurs::TABLES as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'created_by')) {
                Schema::table($table, fn (Blueprint $t) => $t->unsignedBigInteger('created_by')->nullable()->index());
            }
        }
    }

    public function down(): void
    {
        foreach (\App\Support\Createurs::TABLES as $table) {
            if (Schema::hasColumn($table, 'created_by')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn('created_by'));
            }
        }
    }
};
