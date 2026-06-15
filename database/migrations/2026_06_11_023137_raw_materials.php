<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('raw_materials', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Ej: Aceite W809, Pigmento Azul
            $table->string('brand')->nullable();
            $table->decimal('volumen_unitario', 12, 2)->default(0.00);
            $table->string('unit_type'); // ml, l, kg (Unidad de medida individual)
            // El conteo físico de empaques (Ej: 100 latas, 24 bultos)
            $table->integer('unidades')->default(0);
            // El total matemático neto real (Ej: 100 * 0.20 = 20.00 litros totales)
            // Esto te procesará los descuentos de forma limpia en los servicios
            $table->decimal('stock_total', 12, 2)->default(0.00);
            $table->foreignId('type_material_id')
                ->constrained('type_materials')
                ->onDelete('restrict');

            $table->integer('min_alert_unidades')->default(10); // Alerta si quedan pocas unidades/latas
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('raw_materials');
    }
};