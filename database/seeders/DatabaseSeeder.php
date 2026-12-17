<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\ClientCategory;
use App\Models\ClientSubcategory;
use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create permissions
        $permissions = [
            'sales:read', 'sales:write', 'briefing:read', 'clients:read',
            'stock:read', 'stock:write', 'appointments:read', 'appointments:write',
            'tasks:write', 'marketing:read', 'marketing:write', 'campaigns:write',
            'signals:read', 'telemarketing:read', 'telemarketing:write',
            'prospects:read', 'admin',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Create roles
        $salesDavy = Role::firstOrCreate(['name' => 'sales-davy']);
        $salesCedric = Role::firstOrCreate(['name' => 'sales-cedric']);
        $marketing = Role::firstOrCreate(['name' => 'marketing']);
        $telemarketing = Role::firstOrCreate(['name' => 'telemarketing']);
        $admin = Role::firstOrCreate(['name' => 'admin']);

        // Assign permissions to roles
        $salesDavy->givePermissionTo([
            'sales:read', 'sales:write', 'briefing:read', 'clients:read',
            'stock:read', 'appointments:read', 'tasks:write',
        ]);

        $salesCedric->givePermissionTo([
            'sales:read', 'sales:write', 'briefing:read', 'clients:read',
            'stock:read', 'tasks:write',
        ]);

        $marketing->givePermissionTo([
            'marketing:read', 'marketing:write', 'clients:read',
            'campaigns:write', 'signals:read',
        ]);

        $telemarketing->givePermissionTo([
            'telemarketing:read', 'telemarketing:write', 'prospects:read', 'appointments:write',
        ]);

        $admin->givePermissionTo(Permission::all());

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

        // Seed client categories
        $categories = [
            ['name' => 'Horeca', 'slug' => 'horeca', 'description' => 'Cafés, restaurants, hotels'],
            ['name' => 'Drinks Wholesale', 'slug' => 'drinks_wholesale', 'description' => 'Beverage wholesalers'],
            ['name' => 'Catering', 'slug' => 'catering', 'description' => 'Catering companies'],
            ['name' => 'Events', 'slug' => 'events', 'description' => 'Event locations and organizers'],
            ['name' => 'Retail', 'slug' => 'retail', 'description' => 'Retail stores'],
            ['name' => 'Wholesale', 'slug' => 'wholesale', 'description' => 'General wholesale'],
            ['name' => 'Other B2B', 'slug' => 'other_b2b', 'description' => 'Other business-to-business clients'],
        ];

        foreach ($categories as $cat) {
            ClientCategory::create($cat);
        }

        // Seed subcategories
        $horeca = ClientCategory::where('slug', 'horeca')->first();
        if ($horeca) {
            foreach (['Cafés', 'Restaurants', 'Hotels'] as $sub) {
                ClientSubcategory::create([
                    'client_category_id' => $horeca->id,
                    'name' => $sub,
                    'slug' => strtolower(str_replace(' ', '_', $sub)),
                ]);
            }
        }

        // Seed sample products
        Product::factory()->count(20)->create();
    }
}
