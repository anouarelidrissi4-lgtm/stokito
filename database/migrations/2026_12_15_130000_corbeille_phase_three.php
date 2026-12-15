<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Trash, phase 3 (2026-12-15): expenses, categories and treasury accounts go to the trash as well.
return new class extends Migration
{
    private array $tables = ['depenses', 'categories', 'tresorerie_comptes'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->softDeletes();
                $t->unsignedBigInteger('deleted_by')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['deleted_at', 'deleted_by']));
        }
    }
};
