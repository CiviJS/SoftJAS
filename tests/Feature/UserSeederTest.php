<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_admin_from_config()
    {
        config(['app.admin.email' => 'jefe@planta.test', 'app.admin.password' => 'clave-segura-123']);

        $this->seed(UserSeeder::class);

        $admin = User::where('email', 'jefe@planta.test')->firstOrFail();
        $this->assertTrue(Hash::check('clave-segura-123', $admin->password));
    }

    public function test_generates_random_password_when_none_configured()
    {
        config(['app.admin.email' => 'jefe@planta.test', 'app.admin.password' => null]);

        $this->seed(UserSeeder::class);

        $admin = User::where('email', 'jefe@planta.test')->firstOrFail();
        $this->assertFalse(Hash::check('12345678', $admin->password));
    }

    public function test_never_overwrites_an_existing_admin_password()
    {
        config(['app.admin.email' => 'jefe@planta.test', 'app.admin.password' => 'nueva']);
        User::factory()->create(['email' => 'jefe@planta.test', 'password' => Hash::make('la-que-eligio-el-admin')]);

        $this->seed(UserSeeder::class);

        $this->assertTrue(Hash::check('la-que-eligio-el-admin', User::where('email', 'jefe@planta.test')->first()->password));
    }

    public function test_full_demo_seed_runs_and_is_idempotent()
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, \App\Models\RawMaterial::where('name', 'Aceite Hidráulico ISO 68')->count());
        $this->assertSame(35, \App\Models\Machine::count());
    }
}
