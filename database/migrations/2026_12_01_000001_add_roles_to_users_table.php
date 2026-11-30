<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Roles y estado de los usuarios.
     *  - role: superadmin (único, el primer usuario) | admin | operador
     *  - is_active: los usuarios no se borran (su nombre queda en el kardex); se desactivan.
     *  - last_login_at: último ingreso, visible en la administración de usuarios.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('operador')->after('password');
            $table->boolean('is_active')->default(true)->after('role');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
        });

        // Instalaciones existentes: el primer usuario creado pasa a ser el superusuario
        $firstId = DB::table('users')->min('id');
        if ($firstId) {
            DB::table('users')->where('id', $firstId)->update(['role' => 'superadmin']);
            DB::table('users')->where('id', '!=', $firstId)->update(['role' => 'admin']);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'is_active', 'last_login_at']);
        });
    }
};
