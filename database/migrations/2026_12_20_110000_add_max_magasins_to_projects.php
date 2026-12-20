<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** how many stores a company may have; empty = the standard 2 (raised by hand for a company that asks) */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $t) {
            $t->unsignedTinyInteger('max_magasins')->nullable()->after('plan_trial');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $t) {
            $t->dropColumn('max_magasins');
        });
    }
};
