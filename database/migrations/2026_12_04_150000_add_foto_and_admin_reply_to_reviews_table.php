<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->string('foto')->nullable()->after('komentar');
            $table->text('balasan_admin')->nullable()->after('is_visible');
            $table->timestamp('balasan_at')->nullable()->after('balasan_admin');
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn(['foto', 'balasan_admin', 'balasan_at']);
        });
    }
};
