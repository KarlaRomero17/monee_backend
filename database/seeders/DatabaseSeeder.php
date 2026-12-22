<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CountrySeeder::class,
            RolePermissionSeeder::class,
            CategorySeeder::class,
        ]);

        // Usuario admin solo para desarrollo local (cambiar credenciales en entorno real).
        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@monee.local'],
            [
                'name' => 'Monee Admin',
                'password' => Hash::make(env('ADMIN_SEED_PASSWORD', 'change-me-in-env')),
                'email_verified_at' => now(),
            ]
        );

        if (! $admin->hasRole('super_admin')) {
            $admin->assignRole('super_admin');
        }
    }
}
