<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Ej: Funda azul, Polytubo, Antisolar 1/4, Tubopack, Polypack
            $table->string('specification')->nullable(); // Ej: 32 X 65 X 0.5 (sacado de tus pre-facturas)
            $table->integer('stock_bultos')->default(0); // Stock actual listo para despacho
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};