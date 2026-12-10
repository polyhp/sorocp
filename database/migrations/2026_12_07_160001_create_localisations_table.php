<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('localisations', function (Blueprint $table): void {
            $table->id();
            $table->nullableMorphs('localisable');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->geometry('coordinates', subtype: 'point', srid: 4326);
            $table->unsignedInteger('precision_metres')->nullable();
            $table->string('quartier', 120)->nullable()->index();
            $table->string('commune', 120)->nullable()->index();
            $table->string('departement', 120)->nullable();
            $table->string('point_de_repere', 255);
            $table->string('adresse_libre', 255)->nullable();
            $table->string('source', 20)->default('CARTE');
            $table->timestamp('captured_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->spatialIndex('coordinates');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('localisations');
    }
};
