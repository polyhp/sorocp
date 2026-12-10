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
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dossier_id')->constrained('dossiers')->cascadeOnDelete();
            $table->string('type', 60)->index();
            $table->string('chemin_prive', 500);
            $table->string('nom_original', 255)->nullable();
            $table->string('format', 20);
            $table->unsignedBigInteger('taille_octets');
            $table->boolean('est_conforme')->nullable();
            $table->text('commentaire')->nullable();
            $table->foreignId('verifie_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verifie_at')->nullable();
            $table->boolean('est_archive')->default(false)->index();
            $table->timestamp('archived_at')->nullable();
            $table->foreignId('remplace_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
