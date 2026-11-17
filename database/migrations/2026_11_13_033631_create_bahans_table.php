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
        Schema::create('bahans', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->nullable()->unique();
            $table->string('nama_bahan')->unique();
            $table->enum('satuan_dasar',['g', 'ml', 'pcs']);
            $table->decimal('stok_bahan', 14, 3 )->default(0);
            $table->decimal('batas_min_stok', 14, 3)->default(0);
            $table->decimal('harga_per_satuan', 14, 4)->default(0);
            $table->timestamp('harga_diperbarui_at')->nullable();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE bahans ADD CONSTRAINT chk_bahans_stok CHECK (stok_bahan >= 0)');
        DB::statement('ALTER TABLE bahans ADD CONSTRAINT chk_bahans_batas CHECK (batas_min_stok >= 0)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bahans');
    }
};
