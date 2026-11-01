<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['Tomatoes', 180.00, 40],
            ['Potatoes', 110.00, 70],
            ['Onions', 150.00, 50],
            ['Spinach', 60.00, 30],
        ] as [$name, $price, $stock]) {
            Product::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'description' => 'Fresh market produce.',
                    'price' => $price,
                    'stock' => $stock,
                    'is_active' => true,
                ]
            );
        }
    }
}
