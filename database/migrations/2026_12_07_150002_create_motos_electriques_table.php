<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('motos_electriques', function (Blueprint $table): void {
            $table->id();
            $table->string('marque', 80)->default('SPIRO');
            $table->string('modele', 120);
            $table->string('numero_chassis', 80)->unique();
            $table->string('numero_moteur', 80)->nullable()->unique();
            $table->string('immatriculation', 50)->nullable()->unique();
            $table->string('statut', 30)->default('disponible')->index();
            $table->foreignId('dossier_id')->nullable()->constrained('dossiers')->nullOnDelete();
            $table->timestamp('attribuee_at')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['statut', 'modele']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('motos_electriques');
    }
};
