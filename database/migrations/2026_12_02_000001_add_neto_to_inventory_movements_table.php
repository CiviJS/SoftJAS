<?php

use App\Models\RawMaterial;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ingreso por peso: la carga a veces llega como "5 toneladas" sin saber cuántos bultos trae.
     * `neto` guarda la cantidad exacta que se movió en la unidad del material (kg, l o ml),
     * en lugar de deducirla siempre como cantidad × contenido por envase.
     * Los movimientos existentes de materia prima se completan con ese cálculo.
     */
    public function up(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->decimal('neto', 14, 2)->nullable()->after('volumen_unitario');
        });

        DB::table('inventory_movements')
            ->where('movable_type', RawMaterial::class)
            ->update(['neto' => DB::raw('cantidad * volumen_unitario')]);
    }

    public function down(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->dropColumn('neto');
        });
    }
};
