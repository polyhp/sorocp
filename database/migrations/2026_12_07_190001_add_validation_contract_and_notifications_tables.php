<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('dossiers', function (Blueprint $table): void {
            $table->string('numero_contrat', 40)->nullable()->unique()->after('numero');
            $table->string('contrat_verification_token', 80)->nullable()->unique()->after('numero_contrat');
            $table->string('contrat_pdf_status', 20)->default('none')->after('contrat_verification_token');
        });
    }

    public function down(): void
    {
        Schema::table('dossiers', function (Blueprint $table): void {
            $table->dropUnique(['numero_contrat']);
            $table->dropUnique(['contrat_verification_token']);
            $table->dropColumn([
                'numero_contrat',
                'contrat_verification_token',
                'contrat_pdf_status',
            ]);
        });

        Schema::dropIfExists('notifications');
    }
};
