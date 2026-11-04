<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $categoryDefinitions = [
            'Vegetables' => 'Fresh seasonal vegetables.',
            'Fruits' => 'Fresh fruits for everyday goodness.',
            'Herbs & Greens' => 'Fresh herbs and leafy greens.',
        ];

        $categories = [];
        foreach ($categoryDefinitions as $name => $description) {
            $slug = Str::slug($name);
            $categories[$slug] = Category::firstOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'description' => $description, 'is_active' => true]
            );
        }

        $catalogue = [
            ['name' => 'Tomatoes', 'slug' => 'tomatoes', 'sku' => 'VEG-TOM-001', 'category' => 'vegetables', 'description' => 'Juicy, ripe tomatoes selected for everyday cooking and fresh salads.', 'price' => 180, 'stock' => 40, 'unit' => 'kg', 'image' => 'tomatoes.svg', 'featured' => true],
            ['name' => 'Potatoes', 'slug' => 'potatoes', 'sku' => 'VEG-POT-001', 'category' => 'vegetables', 'description' => 'Versatile farm-fresh potatoes, perfect for your favourite family meals.', 'price' => 110, 'stock' => 70, 'unit' => 'kg', 'image' => 'potatoes.svg', 'featured' => true],
            ['name' => 'Onions', 'slug' => 'onions', 'sku' => 'VEG-ONI-001', 'category' => 'vegetables', 'description' => 'A kitchen essential with a balanced flavour for curries, salads and more.', 'price' => 150, 'stock' => 50, 'unit' => 'kg', 'image' => 'onions.svg', 'featured' => true],
            ['name' => 'Spinach', 'slug' => 'spinach', 'sku' => 'GRN-SPI-001', 'category' => 'herbs-greens', 'description' => 'Tender leafy spinach, packed fresh for nutritious everyday meals.', 'price' => 60, 'stock' => 30, 'unit' => 'bunch', 'image' => 'spinach.svg', 'featured' => true],
            ['name' => 'Apples', 'slug' => 'apples', 'sku' => 'FRU-APP-001', 'category' => 'fruits', 'description' => 'Crisp and naturally sweet apples for lunchboxes and snacking.', 'price' => 320, 'stock' => 35, 'unit' => 'kg', 'image' => 'apples.svg', 'featured' => false],
            ['name' => 'Bananas', 'slug' => 'bananas', 'sku' => 'FRU-BAN-001', 'category' => 'fruits', 'description' => 'Soft, naturally sweet bananas for breakfast and smoothies.', 'price' => 220, 'stock' => 45, 'unit' => 'dozen', 'image' => 'bananas.svg', 'featured' => false],
        ];

        foreach ($catalogue as $item) {
            $imageName = $item['image'];
            unset($item['image']);

            $imagePath = 'products/seed-'.$imageName;
            $source = database_path('seeders/product-images/'.$imageName);
            if (is_file($source) && ! Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->put($imagePath, file_get_contents($source));
            }

            $product = Product::firstOrNew(['slug' => $item['slug']]);
            if (! $product->exists) {
                $product->fill([
                    'name' => $item['name'],
                    'sku' => $item['sku'],
                    'category_id' => $categories[$item['category']]->id,
                    'description' => $item['description'],
                    'price' => $item['price'],
                    'stock' => $item['stock'],
                    'unit' => $item['unit'],
                    'image_path' => $imagePath,
                    'is_active' => true,
                    'is_featured' => $item['featured'],
                ]);
            } else {
                // Enrich the four original starter products without resetting live price or stock.
                if (! $product->category_id) $product->category_id = $categories[$item['category']]->id;
                if (! $product->sku) $product->sku = $item['sku'];
                if (! $product->description || $product->description === 'Fresh market produce.') {
                    $product->description = $item['description'];
                }
                if (! $product->image_path) $product->image_path = $imagePath;
                if ($product->unit === 'piece') $product->unit = $item['unit'];
                if ($item['featured']) $product->is_featured = true;
            }

            $product->save();
        }
    }
}
