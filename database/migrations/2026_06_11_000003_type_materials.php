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
        Schema::create('type_materials', function (Blueprint $table) {
        $table->id();
        $table->string('name')->unique(); // "Madera", "Materia Prima", "Lubricante"
        $table->string('slug')->unique(); // "madera", "materia-prima", "lubricante"
        $table->string('description')->nullable();
        $table->timestamps();
        $table->softDeletes(); 
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('type_materials');
    }
};
