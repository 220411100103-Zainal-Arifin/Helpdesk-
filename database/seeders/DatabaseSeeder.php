<?php
namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Role::cases() as $role) {
            User::factory()->create([
                'name' => ucfirst($role->value),
                'email' => "{$role->value}@demo.test",
                'role' => $role,
            ]);
        }

        foreach (['Hardware', 'Software', 'Jaringan', 'Akun/Akses', 'CCTV'] as $name) {
            Category::create(['name' => $name]);
        }
    }
}