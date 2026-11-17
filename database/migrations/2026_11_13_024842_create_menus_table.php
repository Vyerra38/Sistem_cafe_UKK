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
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->nullable()->unique();
            $table->string('nama_menu')->unique();
            $table->decimal('harga_menu', 12, 2);
            $table->enum('kategori_menu', ['Minuman','Makanan'])->default('Minuman');
            $table->boolean('tersedia')->default(true);
            $table->timestamps();
        });

        DB::statement('ALTER TABLE menus ADD CONSTRAINT chk_menus_harga CHECK (harga_menu > 0)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};
