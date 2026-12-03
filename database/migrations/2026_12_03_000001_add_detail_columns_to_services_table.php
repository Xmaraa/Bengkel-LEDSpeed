<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->string('estimasi', 60)->nullable();
            $table->string('rekomendasi_km', 60)->nullable();
            $table->text('cocok_untuk')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['estimasi', 'rekomendasi_km', 'cocok_untuk']);
        });
    }
};
