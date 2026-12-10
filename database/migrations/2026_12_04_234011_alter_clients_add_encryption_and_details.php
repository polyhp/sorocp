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
        Schema::table('clients', function (Blueprint $table) {
            $table->dropIndex(['cip']);
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->string('adresse', 255)->nullable()->after('telephone');
            $table->string('numero_droit_taxi', 80)->nullable()->index()->after('adresse');
            $table->text('cip')->change();
            $table->string('cip_hash', 64)->nullable()->unique()->after('cip');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropUnique(['cip_hash']);
            $table->dropIndex(['numero_droit_taxi']);
            $table->dropColumn(['adresse', 'numero_droit_taxi', 'cip_hash']);
            $table->string('cip', 50)->change();
            $table->index('cip');
        });
    }
};
