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
        Schema::create('pesanans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();  // pembuat pesanan 
            $table->string('sumber');   //sumber pesanan dari kasir atau pelanggan
            $table->dateTime('tanggalpesanan');   
            $table->string('status_pesanan')->default('Baru');
            $table->string('metode_pembayaran');
            $table->decimal('subtotal', 12,2);
            $table->decimal('service', 12,2);
            $table->decimal('pajak', 12,2);
            $table->decimal('total', 12,2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pesanans');
    }
};
