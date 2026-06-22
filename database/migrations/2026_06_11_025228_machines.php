<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('machines', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Ej: EXTRUSORA 1, EXTRUSORA 2
            $table->string('model')->nullable(); // Ej: TSJ-60

            $table->string('brand'); // Marca: hunday o lo que sea la extrusora
        
            $table->string('type')->default('extrusora'); 
            
            $table->decimal('screw_diameter_mm', 8, 2)->nullable(); 
            $table->string('screw_ratio')->nullable(); 
            $table->integer('maintenance_frequency_days')->default(180); 
            $table->integer('Oil_Change_frecuency_days')->default(180); 
            $table->date('last_OilChange_at')->nullable(); 
            $table->date('last_maintenance_at')->nullable(); 
            
            $table->enum('status', ['activa', 'mantenimiento', 'inactiva'])->default('activa');
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('machines');
    }
};

// Me gusta Comentar mi Codigo :DXd