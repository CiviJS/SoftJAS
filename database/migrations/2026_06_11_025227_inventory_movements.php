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
            // Definimos el tipo de movimiento
            $table->enum('type', ['entrada_mp', 'salida_mp', 'entrada_pt', 'salida_pt']); 
            // entrada_mp: Llegó materia prima
            // salida_mp: Se usó materia prima en producción
            // entrada_pt: Se terminó de fabricar producto
            // salida_pt: Despacho / "Lo que se fue hoy"

            // Relaciones polimórficas opcionales o llaves foráneas tradicionales
            $table->foreignId('raw_material_id')->nullable()->constrained('raw_materials')->onDelete('restrict');
            $table->foreignId('product_id')->nullable()->constrained('products')->onDelete('restrict');

            // Cantidades operadas
            $table->decimal('quantity_kg', 12, 2)->nullable(); // Si aplica (ej: los 6000 kg de lineal)
            $table->integer('quantity_bultos')->nullable(); // Si aplica (ej: los 322 bultos de Armenia)

            $table->string('destination_or_source')->nullable(); // Ej: "Armenia", "Proveedor Esenttia", "Turno Día"
            $table->string('responsible_user')->nullable(); // Quién lo registró
            $table->text('notes')->nullable(); // Observaciones extras
            $table->date('movement_date'); // Fecha del hecho (importante por si registran datos ayer u hoy)
            $table->timestamps();
            $table->boolean('is_annuled')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
    }
};