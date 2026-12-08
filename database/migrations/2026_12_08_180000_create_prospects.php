<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // the owner's own sales list (platform level, no project_id): shops found on Google Maps
        Schema::create('prospects', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 150);
            $table->string('telephone', 40);
            $table->string('wa', 20)->unique();
            $table->string('ville', 80)->nullable();
            $table->string('type', 60)->nullable();
            $table->string('statut', 20)->default('a_contacter')->index();
            $table->string('note', 500)->nullable();
            $table->timestamp('contacted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prospects');
    }
};
