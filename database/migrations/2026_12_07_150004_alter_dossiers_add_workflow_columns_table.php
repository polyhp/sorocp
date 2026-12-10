<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dossiers', function (Blueprint $table): void {
            $table->foreignId('moto_electrique_id')
                ->nullable()
                ->after('moto_thermiq_id')
                ->constrained('motos_electriques')
                ->nullOnDelete();
            $table->timestamp('retrait_at')->nullable()->after('valide_at');
            $table->foreignId('retrait_par')->nullable()->after('retrait_at')->constrained('users')->nullOnDelete();
            $table->timestamp('livre_at')->nullable()->after('retrait_par');
            $table->foreignId('livre_par')->nullable()->after('livre_at')->constrained('users')->nullOnDelete();
            $table->timestamp('cloture_at')->nullable()->after('livre_par');
            $table->foreignId('cloture_par')->nullable()->after('cloture_at')->constrained('users')->nullOnDelete();

            $table->index(['statut', 'id']);
        });
    }

    public function down(): void
    {
        Schema::table('dossiers', function (Blueprint $table): void {
            $table->dropIndex(['statut', 'id']);
            $table->dropConstrainedForeignId('moto_electrique_id');
            $table->dropConstrainedForeignId('retrait_par');
            $table->dropConstrainedForeignId('livre_par');
            $table->dropConstrainedForeignId('cloture_par');
            $table->dropColumn(['retrait_at', 'livre_at', 'cloture_at']);
        });
    }
};
