<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Crea o actualiza el usuario administrador/barbero inicial para acceder a /gz-panel.
     */
    public function run(): void
    {
        $email = strtolower(trim((string) env('GZ_ADMIN_EMAIL', 'admin@gzbarber.sv')));
        $password = (string) env('GZ_ADMIN_PASSWORD', 'GZBarber2026!');

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Barbero Admin GZ',
                'password' => Hash::make($password),
                'rol' => User::ROL_ADMIN,
                'activo' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
