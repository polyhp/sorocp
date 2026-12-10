<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('motos_bajaj') && Schema::hasTable('motos_thermiq')) {
            if (DB::table('motos_thermiq')->exists()) {
                throw new RuntimeException('Cannot rename motos_bajaj while motos_thermiq contains records.');
            }

            Schema::drop('motos_thermiq');
        }

        if (Schema::hasTable('motos_bajaj')) {
            Schema::rename('motos_bajaj', 'motos_thermiq');
        }

        if (Schema::hasTable('dossiers')) {
            Schema::table('dossiers', function (Blueprint $table) {
                if (! Schema::hasColumn('dossiers', 'moto_thermiq_id') && Schema::hasColumn('dossiers', 'moto_bajaj_id')) {
                    $table->renameColumn('moto_bajaj_id', 'moto_thermiq_id');
                }

                if (! Schema::hasColumn('dossiers', 'possede_moto_thermiq') && Schema::hasColumn('dossiers', 'possede_moto_bajaj')) {
                    $table->renameColumn('possede_moto_bajaj', 'possede_moto_thermiq');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('dossiers')) {
            Schema::table('dossiers', function (Blueprint $table) {
                if (! Schema::hasColumn('dossiers', 'moto_bajaj_id') && Schema::hasColumn('dossiers', 'moto_thermiq_id')) {
                    $table->renameColumn('moto_thermiq_id', 'moto_bajaj_id');
                }

                if (! Schema::hasColumn('dossiers', 'possede_moto_bajaj') && Schema::hasColumn('dossiers', 'possede_moto_thermiq')) {
                    $table->renameColumn('possede_moto_thermiq', 'possede_moto_bajaj');
                }
            });
        }

        if (Schema::hasTable('motos_thermiq') && ! Schema::hasTable('motos_bajaj')) {
            Schema::rename('motos_thermiq', 'motos_bajaj');
        }
    }
};
