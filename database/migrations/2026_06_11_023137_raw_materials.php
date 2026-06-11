<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('raw_materials', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Ej: Lineal, Alta, PH, Pigmento Verde, Pigmento Azul
            $table->string('brand')->nullable(); // Ej: Esenttia, Sabic, Braskem, Julian
            $table->decimal('stock_kg', 12, 2)->default(0.00); // El inventario real en Kilos
            $table->integer('stock_bultos')->default(0); // El equivalente visual en bultos
            $table->integer('min_alert_bultos')->default(10); // Alerta si baja de cierta cantidad
            $table->softDeletes(); // Para "eliminar" sin perder el historial 
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('raw_materials');
    }
};