<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('motos_thermiq', function (Blueprint $table): void {
            $table->string('numero_chassis', 80)->nullable()->unique()->after('immatriculation');
        });
    }

    public function down(): void
    {
        Schema::table('motos_thermiq', function (Blueprint $table): void {
            $table->dropUnique(['numero_chassis']);
            $table->dropColumn('numero_chassis');
        });
    }
};
