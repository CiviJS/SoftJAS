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
        // El nombre de la tabla pasa a ser machine_maintenances
        Schema::create('machine_maintenances', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('machine_id')->constrained('machines')->onDelete('restrict');
            
            $table->date('maintenance_date');
            $table->string('type')->nullable(); 
            $table->text('description'); 
            $table->string('responsible')->nullable();
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('machine_maintenances');
    }
};