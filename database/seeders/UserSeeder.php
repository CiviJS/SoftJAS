<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
           
            ['email' => 'admin@planta.com'],
            
            [
                'name' => 'Administrador Planta',
                'password' => Hash::make('12345678'), 

                'email_verified_at' => now(),
            ]
        );
    }
}