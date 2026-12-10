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
        Schema::table('garants', function (Blueprint $table) {
            $table->dropIndex(['cip']);
        });

        Schema::table('garants', function (Blueprint $table) {
            $table->date('date_naissance')->nullable()->after('prenom');
            $table->string('adresse', 255)->nullable()->after('telephone');
            $table->string('lien_avec_client', 80)->nullable()->after('adresse');
            $table->text('cip')->change();
            $table->string('cip_hash', 64)->nullable()->index()->after('cip');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('garants', function (Blueprint $table) {
            $table->dropIndex(['cip_hash']);
            $table->dropColumn(['date_naissance', 'adresse', 'lien_avec_client', 'cip_hash']);
            $table->string('cip', 50)->change();
            $table->index('cip');
        });
    }
};
