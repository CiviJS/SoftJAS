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
            

            $table->enum('type', [
                'entrada_mp',           
                'salida_mp',            
                'salida_mantenimiento', 
                'entrada_pt',          
                'salida_pt'          
            ]);
            $table->morphs('movable'); 
            $table->integer('cantidad')->default(0); 
            $table->decimal('volumen_unitario', 12, 2)->default(0.00);
            $table->string('destination_or_source')->nullable();
            $table->string('responsible_user')->nullable(); 
            $table->text('notes')->nullable(); 
            $table->date('movement_date'); 
            $table->timestamps();
            $table->softDeletes(); 
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
    }
};