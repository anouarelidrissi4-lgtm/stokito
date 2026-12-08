<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Where each field is printed on the cheques of one bank (2026-12-08). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cheque_modeles', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('project_id')->nullable();
            $t->boolean('is_demo')->default(false);
            $t->string('banque', 100);
            $t->decimal('largeur', 5, 1);
            $t->decimal('hauteur', 5, 1);
            $t->json('champs');
            $t->string('papier', 10)->default('cheque');
            $t->decimal('decalage_x', 5, 1)->default(0);
            $t->decimal('decalage_y', 5, 1)->default(0);
            $t->string('photo_path')->nullable();
            $t->timestamps();
            $t->unique(['project_id', 'is_demo', 'banque'], 'cheque_modeles_banque_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cheque_modeles');
    }
};
