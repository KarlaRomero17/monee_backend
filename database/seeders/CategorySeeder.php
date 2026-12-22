<?php

namespace Database\Seeders;

use App\Models\TransactionCategory;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Comida', 'type' => 'expense'],
            ['name' => 'Hormiga', 'type' => 'expense'],
            ['name' => 'Fijo', 'type' => 'expense'],
            ['name' => 'Salud', 'type' => 'expense'],
            ['name' => 'Transporte', 'type' => 'expense'],
            ['name' => 'Servicios', 'type' => 'expense'],
            ['name' => 'Entretenimiento', 'type' => 'expense'],
            ['name' => 'Educación', 'type' => 'expense'],
            ['name' => 'Ahorro', 'type' => 'both'],
            ['name' => 'Deuda', 'type' => 'both'],
            ['name' => 'Lote 14-1', 'type' => 'expense'],
            ['name' => 'Ingreso salario', 'type' => 'income'],
            ['name' => 'Ingreso extra', 'type' => 'income'],
        ];

        foreach ($categories as $cat) {
            TransactionCategory::updateOrCreate(
                ['user_id' => null, 'name' => $cat['name']],
                ['type' => $cat['type'], 'is_system' => true]
            );
        }
    }
}
