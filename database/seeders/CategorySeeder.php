<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Networking',
                'slug' => 'networking',
                'description' => 'Perangkat jaringan komputer.',
            ],
            [
                'name' => 'Server',
                'slug' => 'server',
                'description' => 'Perangkat server dan pendukungnya.',
            ],
            [
                'name' => 'Accessories',
                'slug' => 'accessories',
                'description' => 'Aksesoris jaringan dan komputer.',
            ],
            [
                'name' => 'Storage',
                'slug' => 'storage',
                'description' => 'Perangkat penyimpanan data.',
            ],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['slug' => $category['slug']],
                $category + ['is_active' => true]
            );
        }
    }
}
