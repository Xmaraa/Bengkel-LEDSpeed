<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->string('badge', 40)->nullable();
            $table->text('deskripsi')->nullable();
            $table->text('fitur')->nullable();
            $table->boolean('populer')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['badge', 'deskripsi', 'fitur', 'populer']);
        });
    }
};
