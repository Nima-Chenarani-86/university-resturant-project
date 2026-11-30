<?php

namespace Database\Seeders;

use App\Models\Food;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with demo accounts and menu items.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@university.edu'],
            [
                'name' => 'Restaurant Admin',
                'password' => Hash::make('password123'),
                'role' => 'admin',
            ]
        );

        User::firstOrCreate(
            ['email' => 'student@university.edu'],
            [
                'name' => 'University Student',
                'password' => Hash::make('password123'),
                'role' => 'customer',
            ]
        );

        $menu = [
            ['name' => 'Pizza Margherita', 'description' => 'Tomato sauce, mozzarella and fresh basil', 'price' => 8.50, 'category' => 'Main Course', 'available' => true],
            ['name' => 'Chicken Burger', 'description' => 'Grilled chicken with lettuce and mayonnaise', 'price' => 7.00, 'category' => 'Main Course', 'available' => true],
            ['name' => 'Greek Salad', 'description' => 'Tomato, cucumber, feta cheese and olives', 'price' => 5.50, 'category' => 'Starter', 'available' => true],
            ['name' => 'French Fries', 'description' => 'Crispy golden potatoes', 'price' => 3.00, 'category' => 'Side', 'available' => true],
            ['name' => 'Orange Juice', 'description' => 'Freshly squeezed orange juice', 'price' => 2.50, 'category' => 'Drink', 'available' => true],
        ];

        foreach ($menu as $item) {
            Food::firstOrCreate(['name' => $item['name']], $item);
        }
    }
}
