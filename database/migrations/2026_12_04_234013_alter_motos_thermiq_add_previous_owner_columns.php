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
        Schema::table('motos_thermiq', function (Blueprint $table) {
            $table->boolean('carte_grise_ancien_proprietaire')->default(false)->after('etat_acquisition');
            $table->string('nom_ancien_proprietaire', 150)->nullable()->after('carte_grise_ancien_proprietaire');
            $table->json('carte_grise_images')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('motos_thermiq', function (Blueprint $table) {
            $table->dropColumn(['carte_grise_ancien_proprietaire', 'nom_ancien_proprietaire']);
        });
    }
};
