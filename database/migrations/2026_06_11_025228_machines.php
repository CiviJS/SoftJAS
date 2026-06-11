<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\SoftDeletes;
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('machines', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Ej: EXTRUSORA 1, EXTRUSORA 2, SELLADORA 1, COMPRESOR DE AIRE
            $table->string('model')->nullable(); // Ej: TSJ-60 (Basado en la hoja de especificaciones)
            
            // Características técnicas útiles para mantenimiento
            $table->decimal('screw_diameter_mm', 8, 2)->nullable(); // Diámetro de husillo (ej: 60mm)
            $table->string('screw_ratio')->nullable(); // Relación de husillo (ej: "28 : 1")
            
            // Estado operativo actual de la máquina
            $table->enum('status', ['activa', 'mantenimiento', 'inactiva'])->default('activa');
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('machines');
    }
};