<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Chantiers (2026-12-23): sites a company works on at the same time; costs and sales are tagged with chantier_id. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chantiers', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('project_id')->index();
            $t->boolean('is_demo')->default(false);
            $t->string('nom', 150);
            $t->unsignedBigInteger('client_id')->nullable();
            $t->string('adresse', 255)->nullable();
            $t->date('date_debut')->nullable();
            $t->date('date_fin')->nullable();
            $t->decimal('budget', 14, 2)->nullable();
            $t->string('statut', 20)->default('en_cours');
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        foreach (['depenses', 'factures', 'factures_achat', 'employe_presences'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->unsignedBigInteger('chantier_id')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        foreach (['depenses', 'factures', 'factures_achat', 'employe_presences'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn('chantier_id');
            });
        }
        Schema::dropIfExists('chantiers');
    }
};
