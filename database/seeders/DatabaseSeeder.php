<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@sulo.test')],
            ['name' => 'Admin SULO', 'password' => Hash::make(env('ADMIN_PASSWORD', 'ganti-password-ini'))],
        );

        $this->call(ContohDataSeeder::class);
    }
}
