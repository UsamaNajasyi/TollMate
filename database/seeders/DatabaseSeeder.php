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
        $this->call(JavaTollTariffSeeder::class);

        $adminEmail = config('tollmate.admin_email');
        $adminPassword = config('tollmate.admin_password');

        if (filled($adminEmail) && filled($adminPassword)) {
            User::query()->updateOrCreate(
                ['email' => $adminEmail],
                [
                    'name' => config('tollmate.admin_name'),
                    'password' => $adminPassword,
                    'role' => 'admin',
                ],
            );
        }
    }
}
