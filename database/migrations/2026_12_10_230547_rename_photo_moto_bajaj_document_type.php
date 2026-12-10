<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('documents')) {
            DB::table('documents')
                ->where('type', 'photo_moto_bajaj')
                ->update(['type' => 'photo_moto_thermiq']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('documents')) {
            DB::table('documents')
                ->where('type', 'photo_moto_thermiq')
                ->update(['type' => 'photo_moto_bajaj']);
        }
    }
};
