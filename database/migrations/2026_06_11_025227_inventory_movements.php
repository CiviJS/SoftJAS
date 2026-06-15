<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            
            // Definimos todos los tipos reales y específicos de la planta
            $table->enum('type', [
                'entrada_mp',           // Llegó materia prima / insumos a bodega
                'salida_mp',            // Se usó materia prima en las extrusoras (Mezcla)
                'salida_mantenimiento', // Consumo de aceites/lubricantes para las máquinas
                'entrada_pt',           // Se terminó de fabricar producto terminado
                'salida_pt'             // Despacho / "Lo que se fue hoy" (Ventas)
            ]); 

            // Llaves foráneas con integridad referencial (Restrict evita borrar si hay historial)
            $table->foreignId('raw_material_id')->nullable()->constrained('raw_materials')->onDelete('restrict');
            $table->foreignId('product_id')->nullable()->constrained('products')->onDelete('restrict');

            // Cantidades operadas bajo tu nueva ingeniería intuitiva
            $table->integer('cantidad')->default(0); // El conteo físico de empaques/latas/bultos/unidades que se mueven
            $table->decimal('volumen_unitario', 12, 2)->default(0.00); // Lo que contiene cada unidad en ese momento

            $table->string('destination_or_source')->nullable(); // Ej: "Armenia", "Proveedor Esenttia", "Extrusora #01"
            $table->string('responsible_user')->nullable(); // Quién lo registró (Ej: Jason, Operario Almacén)
            $table->text('notes')->nullable(); // Observaciones o detalles del movimiento
            $table->date('movement_date'); // Fecha del hecho para un histórico real y reportes del Kardex
            $table->boolean('is_annuled')->default(false); // Auditoría para cancelaciones
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
    }
};