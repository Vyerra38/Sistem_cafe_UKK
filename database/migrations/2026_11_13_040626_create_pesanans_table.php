<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pesanans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pelanggan_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('kasir_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('nomor_meja')->nullable(); 
            $table->dateTime('dipesan_pada');
            $table->enum('metode_pembayaran',['Tunai','QRIS']);  
            $table->enum('status_pesanan',['Baru', 'Diproses', 'Selesai', 'Dibatalkan'])->default('Baru');
            $table->decimal('subtotal', 14,2)->default(0);
            $table->decimal('service', 14,2)->default(0);
            $table->decimal('pajak', 14,2)->default(0);
            $table->decimal('total', 14,2)->default(0);
            $table->timestamps();
        });

        DB::statement('ALTER TABLE pesanans ADD CONSTRAINT chk_pesanans_meja CHECK (nomor_meja BETWEEN 1 AND 10)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pesanans');
    }
};
