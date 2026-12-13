<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = config('app.super_admin');

        if (! $admin['email'] || ! $admin['password']) {
            $this->command->error('Définissez SUPER_ADMIN_EMAIL et SUPER_ADMIN_PASSWORD dans le fichier .env');

            return;
        }

        User::updateOrCreate(
            ['email' => $admin['email']],
            ['name' => $admin['name'], 'password' => $admin['password'], 'role' => User::ROLE_SUPER_ADMIN, 'is_active' => true],
        );

        foreach (['Robes', 'Ensembles', 'Sacs', 'Chaussures', 'Bijoux & Accessoires', 'Parfums & Cosmétiques'] as $name) {
            Category::firstOrCreate(['name' => $name]);
        }

        $this->command->info('Super admin prêt : '.$admin['email']);
    }
}
