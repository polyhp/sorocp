<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_filters', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('scope', 40)->default('exports')->index();
            $table->string('name', 100);
            $table->json('filters');
            $table->timestamps();

            $table->index(['user_id', 'scope']);
        });

        Schema::create('generated_exports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('domain', 40)->index();
            $table->string('format', 10);
            $table->string('status', 20)->default('pending')->index();
            $table->string('file_path', 255)->nullable();
            $table->string('filename', 180)->nullable();
            $table->unsignedInteger('row_count')->default(0);
            $table->json('filters')->nullable();
            $table->string('error_message', 500)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('generated_exports');
        Schema::dropIfExists('saved_filters');
    }
};
