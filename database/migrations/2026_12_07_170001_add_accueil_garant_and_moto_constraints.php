<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('garants', function (Blueprint $table): void {
            $table->string('profession', 120)->nullable()->after('lien_avec_client');
            $table->string('lieu_travail', 255)->nullable()->after('adresse');
            $table->boolean('meme_adresse_client')->default(false)->after('lieu_travail');
            $table->index('telephone');
        });

        Schema::table('motos_thermiq', function (Blueprint $table): void {
            $table->dropIndex('motos_thermiq_immatriculation_index');
            $table->unique('immatriculation');
        });
    }

    public function down(): void
    {
        Schema::table('motos_thermiq', function (Blueprint $table): void {
            $table->dropUnique('motos_thermiq_immatriculation_unique');
            $table->index('immatriculation');
        });

        Schema::table('garants', function (Blueprint $table): void {
            $table->dropIndex('garants_telephone_index');
            $table->dropColumn(['profession', 'lieu_travail', 'meme_adresse_client']);
        });
    }
};
