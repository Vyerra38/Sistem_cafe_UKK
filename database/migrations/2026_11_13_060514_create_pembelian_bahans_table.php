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
        Schema::create('pembelian_bahans', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->string('supplier')->nullable();
            $table->foreignId('bahan_id')->constrained();
            $table->decimal('jumlah', 12, 3);
            $table->decimal('harga_satuan', 12, 2);
            $table->decimal('total_harga', 14, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pembelian_bahans');
    }
};
