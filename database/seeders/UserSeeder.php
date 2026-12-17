<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create users
        $davy = User::factory()->create([
            'name' => 'Davy',
            'email' => 'davy@alcoholvrij.be',
            'password' => bcrypt('password'),
        ]);
        $davy->assignRole('sales-davy');

        $cedric = User::factory()->create([
            'name' => 'Cedric',
            'email' => 'cedric@alcoholvrij.be',
            'password' => bcrypt('password'),
        ]);
        $cedric->assignRole('sales-cedric');

        $marketer = User::factory()->create([
            'name' => 'Marketing',
            'email' => 'marketing@alcoholvrij.be',
            'password' => bcrypt('password'),
        ]);
        $marketer->assignRole('marketing');

        $telemarketer = User::factory()->create([
            'name' => 'Telemarketing',
            'email' => 'telemarketing@alcoholvrij.be',
            'password' => bcrypt('password'),
        ]);
        $telemarketer->assignRole('telemarketing');

        $adminUser = User::factory()->create([
            'name' => 'Admin',
            'email' => 'info@jvp-web.be',
            'password' => bcrypt('Gooik1986!'),
        ]);
        $adminUser->assignRole('admin');
    }
}
