<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Trazabilidad: qué usuario creó cada registro (trait App\Models\Concerns\RecordsCreator)
     * y qué usuario anuló cada movimiento del kardex.
     * Los registros anteriores quedan en null y se muestran como "Sistema".
     */
    private array $tables = ['inventory_movements', 'machine_maintenances', 'raw_materials', 'products', 'machines', 'type_materials'];

    public function up(): void
    {
        foreach ($this->tables as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            });
        }

        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->foreignId('annulled_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('annulled_by');
        });

        foreach ($this->tables as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('created_by');
            });
        }
    }
};
