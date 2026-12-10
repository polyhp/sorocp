<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dossiers', function (Blueprint $table): void {
            $table->unsignedInteger('version')->default(1)->after('statut');
            $table->index(['statut', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('dossiers', function (Blueprint $table): void {
            $table->dropIndex(['statut', 'created_at']);
            $table->dropColumn('version');
        });
    }
};
