<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lines typed by hand in a supplier's ledger: old debts and old payments of the paper notebook. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fournisseur_operations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('project_id')->nullable();
            $t->boolean('is_demo')->default(false);
            $t->foreignId('fournisseur_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->string('libelle', 150);
            $t->decimal('montant', 12, 2);
            $t->string('sens', 6);   // debit = we owe him, credit = we paid him
            $t->timestamps();
            $t->softDeletes();
            $t->index(['project_id', 'is_demo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fournisseur_operations');
    }
};
