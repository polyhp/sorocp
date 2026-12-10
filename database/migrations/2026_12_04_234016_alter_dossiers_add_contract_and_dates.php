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
        Schema::table('dossiers', function (Blueprint $table) {
            $table->foreignId('contract_type_id')->nullable()->after('moto_thermiq_id')->constrained('contract_types')->nullOnDelete();
            $table->unsignedInteger('prix_journalier_fige')->nullable()->after('contract_type_id');
            $table->unsignedInteger('acompte')->default(0)->after('prix_journalier_fige');
            $table->date('date_signature')->nullable()->after('acompte');
            $table->date('date_debut')->nullable()->after('date_signature');
            $table->date('date_fin_estimee')->nullable()->after('date_debut');
            $table->foreignId('agent_id')->nullable()->after('valide_par')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dossiers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('contract_type_id');
            $table->dropConstrainedForeignId('agent_id');
            $table->dropColumn([
                'prix_journalier_fige',
                'acompte',
                'date_signature',
                'date_debut',
                'date_fin_estimee',
            ]);
        });
    }
};
