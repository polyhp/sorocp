<?php

use App\Enums\DossierStatut;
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
        Schema::create('dossiers', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 30)->unique();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('garant_id')->nullable()->constrained('garants')->nullOnDelete();
            $table->foreignId('moto_thermiq_id')->nullable()->constrained('motos_thermiq')->nullOnDelete();
            $table->boolean('possede_moto_thermiq')->default(false);
            $table->boolean('a_droit_taxi')->default(false);
            $table->string('statut', 20)->default(DossierStatut::Brouillon->value)->index();
            $table->timestamp('soumis_at')->nullable();
            $table->timestamp('valide_at')->nullable();
            $table->foreignId('valide_par')->nullable()->constrained('users')->nullOnDelete();
            $table->text('motif_refus')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dossiers');
    }
};
