<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dossier_avis', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('dossier_id')->constrained('dossiers')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('etape', 30)->index();
            $table->string('role_name', 40);
            $table->string('decision', 40)->nullable();
            $table->text('contenu');
            $table->timestamps();

            $table->index(['dossier_id', 'etape', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dossier_avis');
    }
};
