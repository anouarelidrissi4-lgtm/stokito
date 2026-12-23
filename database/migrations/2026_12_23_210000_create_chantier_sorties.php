<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Goods taken out of stock for a chantier, valued at the purchase price of the day (2026-12-23). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chantier_sorties', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('project_id')->index();
            $t->boolean('is_demo')->default(false);
            $t->unsignedBigInteger('chantier_id')->index();
            $t->unsignedBigInteger('product_id')->index();
            $t->decimal('quantity', 14, 3);
            $t->decimal('cout_unitaire', 14, 2)->default(0);
            $t->date('date');
            $t->string('notes', 255)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chantier_sorties');
    }
};
