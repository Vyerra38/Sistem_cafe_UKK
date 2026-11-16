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
        // User::factory(10)->create();

        User::updateOrCreate(['akun' => 'manager'],[
            'name' => 'Manager Senja',
            'password' => ('manager123'),
            'role' => 'manager'
        ]);

        User::updateOrCreate(['akun' => 'kasir'],[
            'name' => 'Kasir Senja',
            'password' => ('kasir123'),
            'role' => 'kasir'
        ]);

        User::updateOrCreate(['akun' => '085624490000'],[
            'name' => 'Pelanggan Senja',
            'password' => ('pelanggan123'),
            'role' => 'pelanggan'
        ]);
    }
}
