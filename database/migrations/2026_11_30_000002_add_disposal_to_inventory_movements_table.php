<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Desechos de materia prima:
     *  - "type" pasa de enum a string para admitir "desecho_mp" (y futuros tipos) sin
     *    tocar restricciones CHECK en cada motor. Los valores válidos se validan en la app
     *    (InventoryMovement::TYPES).
     *  - "reason": motivo del desecho (dañado, vencido, contaminado…).
     */
    public function up(): void
    {
        // En PostgreSQL el enum de Laravel es varchar + CHECK: se elimina la restricción
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE inventory_movements DROP CONSTRAINT IF EXISTS inventory_movements_type_check');
        }

        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->string('type', 30)->change();
            $table->string('reason', 40)->nullable()->after('type');
            $table->index(['movement_date', 'type']);
        });
    }

    public function down(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->dropIndex(['movement_date', 'type']);
            $table->dropColumn('reason');
        });
    }
};
