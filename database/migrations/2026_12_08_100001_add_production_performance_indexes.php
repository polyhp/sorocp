<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dossiers', function (Blueprint $table): void {
            $table->index(['statut', 'updated_at'], 'idx_dossiers_statut_updated');
            $table->index(['statut', 'soumis_at'], 'idx_dossiers_statut_soumis');
            $table->index(['statut', 'valide_at', 'retrait_at'], 'idx_dossiers_statut_valide_retrait');
            $table->index(['statut', 'retrait_at'], 'idx_dossiers_statut_retrait');
            $table->index(['agent_id', 'statut'], 'idx_dossiers_agent_statut');
        });

        Schema::table('documents', function (Blueprint $table): void {
            $table->index(['dossier_id', 'est_archive', 'type'], 'idx_documents_dossier_active_type');
        });

        Schema::table('localisations', function (Blueprint $table): void {
            $table->index(['commune', 'quartier'], 'idx_localisations_commune_quartier');
        });

        if (Schema::hasTable('notifications')) {
            Schema::table('notifications', function (Blueprint $table): void {
                $table->index(['notifiable_type', 'notifiable_id', 'read_at'], 'idx_notifications_unread');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('notifications')) {
            Schema::table('notifications', function (Blueprint $table): void {
                $table->dropIndex('idx_notifications_unread');
            });
        }

        Schema::table('localisations', function (Blueprint $table): void {
            $table->dropIndex('idx_localisations_commune_quartier');
        });

        Schema::table('documents', function (Blueprint $table): void {
            $table->dropIndex('idx_documents_dossier_active_type');
        });

        Schema::table('dossiers', function (Blueprint $table): void {
            $table->dropIndex('idx_dossiers_statut_updated');
            $table->dropIndex('idx_dossiers_statut_soumis');
            $table->dropIndex('idx_dossiers_statut_valide_retrait');
            $table->dropIndex('idx_dossiers_statut_retrait');
            $table->dropIndex('idx_dossiers_agent_statut');
        });
    }
};
