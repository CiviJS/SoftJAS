<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Foto de cada máquina, ya optimizada (WebP, máx. 960 px, ~30–80 KB).
     *
     * Se guarda en la base de datos (base64) y no en disco porque el disco de Render es
     * efímero: cada despliegue borraría las fotos. Tabla aparte para que listar máquinas
     * no cargue los bytes de la imagen.
     */
    public function up(): void
    {
        Schema::create('machine_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('machine_id')->unique()->constrained('machines')->cascadeOnDelete();
            $table->string('mime', 30)->default('image/webp');
            $table->longText('data'); // base64 (portátil entre SQLite y PostgreSQL)
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->unsignedInteger('bytes');
            $table->string('hash', 16); // versión para caché del navegador
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('machine_images');
    }
};
