<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * The service categories HandyHub starts with. Safe to run again: existing ones are updated.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Home Cleaning', 'icon' => '🧹', 'description' => 'Regular, deep and move-out cleaning.'],
            ['name' => 'Plumbing', 'icon' => '🔧', 'description' => 'Leaks, installs and emergency repairs.'],
            ['name' => 'Electrical', 'icon' => '💡', 'description' => 'Wiring, lighting and appliance fitting.'],
            ['name' => 'Tutoring', 'icon' => '📚', 'description' => 'Math, languages, science and test prep.'],
            ['name' => 'Beauty & Spa', 'icon' => '💅', 'description' => 'Hair, nails, massage and skincare.'],
            ['name' => 'Moving', 'icon' => '📦', 'description' => 'Packing, loading and local moves.'],
            ['name' => 'Gardening', 'icon' => '🌿', 'description' => 'Lawn care, planting and landscaping.'],
            ['name' => 'Photography', 'icon' => '📷', 'description' => 'Events, portraits and product shoots.'],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(['name' => $category['name']], $category);
        }
    }
}
