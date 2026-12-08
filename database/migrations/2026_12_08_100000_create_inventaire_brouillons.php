<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The count being typed, saved as it goes (one per user), so that leaving the page loses nothing. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventaire_brouillons', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('project_id')->nullable()->index();
            $t->boolean('is_demo')->default(false);
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->json('counted');
            $t->json('seen');
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->unique('user_id', 'inv_brouillons_user_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventaire_brouillons');
    }
};
