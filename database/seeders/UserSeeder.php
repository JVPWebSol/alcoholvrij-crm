<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class UserSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Ensure roles exist
        $roles = ['admin', 'sales-davy', 'sales-cedric', 'sales-nadine', 'sales-stephanie', 'marketing', 'telemarketing'];
        foreach ($roles as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        // Create users
        $davy = User::updateOrCreate(
            ['email' => 'davy@alcoholvrij.be'],
            [
                'name' => 'Davy',
                'password' => bcrypt('Alcoholvrij123!'),
            ]
        );
        $davy->assignRole('sales-davy');

        $cedric = User::updateOrCreate(
            ['email' => 'cedric@alcoholvrij.be'],
            [
                'name' => 'Cedric',
                'password' => bcrypt('Alcoholvrij123!'),
            ]
        );
        $cedric->assignRole('sales-cedric');

        $nadine = User::updateOrCreate(
            ['email' => 'nadine@alcoholvrij.be'],
            [
                'name' => 'Nadine',
                'password' => bcrypt('Alcoholvrij123!'),
            ]
        );
        $nadine->assignRole('sales-nadine');

        $stefanie = User::updateOrCreate(
            ['email' => 'stefanie@alcoholvrij.be'],
            [
                'name' => 'Stephanie',
                'password' => bcrypt('Alcoholvrij123!'),
            ]
        );
        $stefanie->assignRole('sales-nadine');

        $marketer = User::updateOrCreate(
            ['email' => 'marketing@alcoholvrij.be'],
            [
                'name' => 'Marketing',
                'password' => bcrypt('password'),
            ]
        );
        $marketer->assignRole('marketing');

        $telemarketer = User::updateOrCreate(
            ['email' => 'telemarketing@alcoholvrij.be'],
            [
                'name' => 'Telemarketing',
                'password' => bcrypt('password'),
            ]
        );
        $telemarketer->assignRole('telemarketing');

        $adminUser = User::updateOrCreate(
            ['email' => 'info@jvp-web.be'],
            [
                'name' => 'JimboVPAdmin',
                'password' => bcrypt('Gooik1986!'),
            ]
        );
        $adminUser->assignRole('admin');
    }
}
