<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Example data flag (« Voir un exemple en 1 clic ») and the one-time activation reminder (2026-12-17). */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['clients', 'products', 'devis'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->boolean('is_example')->default(false);
            });
        }
        Schema::table('users', function (Blueprint $t) {
            $t->timestamp('onboarding_reminded_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['clients', 'products', 'devis'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('is_example'));
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('onboarding_reminded_at'));
    }
};
