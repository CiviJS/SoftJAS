<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('consumable_maintenance', function (Blueprint $table) {
            $table->id();
            // Conecta con tu tabla de mantenimientos
            $table->foreignId('maintenance_id')->constrained()->onDelete('cascade');
            // Conecta con tu tabla de consumibles/inventario
            $table->foreignId('raw_material')->constrained()->onDelete('cascade');

            $table->integer('cantidad_usada')->default(1);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
