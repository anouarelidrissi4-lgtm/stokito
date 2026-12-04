<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Till carts put on hold. Not accounting records: they are deleted when taken back (2026-12-04). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('caisse_attentes', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('project_id')->nullable()->index();
            $t->boolean('is_demo')->default(false);
            $t->unsignedBigInteger('user_id')->nullable();
            $t->unsignedBigInteger('client_id')->nullable();
            $t->string('label', 150);
            $t->json('cart');
            $t->decimal('total', 12, 2)->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('caisse_attentes');
    }
};
