<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table): void {
            $table->unsignedInteger('version')->default(1)->after('taille_octets');
            $table->char('sha256', 64)->nullable()->index()->after('version');
        });

        Schema::table('dossier_avis', function (Blueprint $table): void {
            $table->json('checklist')->nullable()->after('contenu');
            $table->unsignedTinyInteger('note')->nullable()->after('checklist');
            $table->decimal('gps_visite_lat', 10, 7)->nullable()->after('note');
            $table->decimal('gps_visite_lng', 10, 7)->nullable()->after('gps_visite_lat');
            $table->unsignedInteger('distance_ecart_metres')->nullable()->after('gps_visite_lng');
        });
    }

    public function down(): void
    {
        Schema::table('dossier_avis', function (Blueprint $table): void {
            $table->dropColumn([
                'checklist',
                'note',
                'gps_visite_lat',
                'gps_visite_lng',
                'distance_ecart_metres',
            ]);
        });

        Schema::table('documents', function (Blueprint $table): void {
            $table->dropIndex(['sha256']);
            $table->dropColumn(['version', 'sha256']);
        });
    }
};
