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
        Schema::table('clients', function (Blueprint $table): void {
            $table->string('nom', 100)->nullable()->change();
            $table->string('prenom', 100)->nullable()->change();
            $table->date('date_naissance')->nullable()->change();
            $table->string('telephone', 30)->nullable()->change();
            $table->text('cip')->nullable()->change();
            $table->date('date_expiration_droit_taxi')->nullable()->after('numero_droit_taxi');
        });

        Schema::table('garants', function (Blueprint $table): void {
            $table->string('nom', 100)->nullable()->change();
            $table->string('prenom', 100)->nullable()->change();
            $table->string('telephone', 30)->nullable()->change();
            $table->text('cip')->nullable()->change();
        });

        Schema::table('motos_thermiq', function (Blueprint $table): void {
            $table->string('modele', 120)->nullable()->change();
            $table->string('immatriculation', 50)->nullable()->change();
            $table->string('numero_chassis', 80)->nullable()->change();
            $table->string('etat_acquisition', 30)->nullable()->change();
        });

        Schema::table('dossiers', function (Blueprint $table): void {
            $table->foreignId('visite_agent_id')
                ->nullable()
                ->after('agent_id')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dossiers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('visite_agent_id');
        });

        Schema::table('clients', function (Blueprint $table): void {
            $table->dropColumn('date_expiration_droit_taxi');
        });
    }
};
