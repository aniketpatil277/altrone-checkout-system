<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create Admin and Customer
        \App\Models\User::factory()->create(['name' => 'Admin User', 'email' => 'admin@altrone.com', 'role' => 'admin', 'password' => bcrypt('password')]);
        \App\Models\User::factory()->create(['name' => 'Test Customer', 'email' => 'customer@altrone.com', 'role' => 'customer', 'password' => bcrypt('password')]);

        // Create Vendors
        $vendor1 = \App\Models\Vendor::create(['name' => 'ElectroShop']);
        $vendor2 = \App\Models\Vendor::create(['name' => 'FashionHub']);

        // Create Products
        \App\Models\Product::create(['vendor_id' => $vendor1->id, 'name' => 'Laptop', 'price' => 1200.00, 'stock' => 10]);
        \App\Models\Product::create(['vendor_id' => $vendor1->id, 'name' => 'Headphones', 'price' => 150.00, 'stock' => 50]);
        \App\Models\Product::create(['vendor_id' => $vendor2->id, 'name' => 'T-Shirt', 'price' => 25.00, 'stock' => 100]);
    }
}
