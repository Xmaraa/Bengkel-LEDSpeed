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
        Schema::table('reservations', function (Blueprint $table) {
            $table->string('midtrans_order_id')->nullable()->unique();
            $table->unsignedBigInteger('total_amount')->default(0);
            $table->string('snap_token')->nullable();
            $table->enum('payment_status', ['unpaid', 'paid', 'expired'])->default('unpaid');
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            //
        });
    }
};
