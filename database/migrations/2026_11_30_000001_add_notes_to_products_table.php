<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * El formulario de productos ya pedía "Notas u Observaciones" y la vista las mostraba,
     * pero la columna no existía: el dato se perdía en silencio.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->text('notes')->nullable()->after('stock_bultos');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('notes');
        });
    }
};
