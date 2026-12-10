<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dossier_avis', function (Blueprint $table): void {
            $table->unsignedInteger('gps_visite_precision_metres')->nullable()->after('gps_visite_lng');
            $table->timestamp('gps_visite_captured_at')->nullable()->after('gps_visite_precision_metres');
            $table->text('commentaire_ecart')->nullable()->after('distance_ecart_metres');
            $table->string('sync_token', 80)->nullable()->unique()->after('commentaire_ecart');
        });
    }

    public function down(): void
    {
        Schema::table('dossier_avis', function (Blueprint $table): void {
            $table->dropUnique(['sync_token']);
            $table->dropColumn([
                'gps_visite_precision_metres',
                'gps_visite_captured_at',
                'commentaire_ecart',
                'sync_token',
            ]);
        });
    }
};
