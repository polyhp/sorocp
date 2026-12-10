<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('contract_type_price_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_type_id')->constrained('contract_types')->cascadeOnDelete();
            $table->unsignedInteger('ancien_prix_journalier')->nullable();
            $table->unsignedInteger('nouveau_prix_journalier');
            $table->date('date_effet')->index();
            $table->foreignId('modifie_par')->nullable()->constrained('users')->nullOnDelete();
            $table->string('commentaire', 255)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contract_type_price_histories');
    }
};
