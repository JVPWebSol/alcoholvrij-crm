<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Client;
use App\Models\Product;
use App\Models\StockMovement;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiScopeTest extends TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'sales-davy']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'sales-cedric']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'marketing']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'admin']);
    }

    public function test_sales_davy_can_access_clients_and_stock(): void
    {
        $user = User::factory()->create();
        $user->assignRole('sales-davy');

        Sanctum::actingAs($user, [
            'sales:read', 'stock:read', 'clients:read',
        ]);

        $response = $this->getJson('/api/v1/clients');

        $response->assertStatus(200);
    }

    public function test_sales_cedric_cannot_access_marketing_endpoints(): void
    {
        $user = User::factory()->create();
        $user->assignRole('sales-cedric');

        Sanctum::actingAs($user, [
            'sales:read', 'clients:read', 'stock:read',
        ]);

        $response = $this->getJson('/api/v1/marketing/campaigns');

        $response->assertStatus(403);
    }

    public function test_marketing_can_access_campaigns(): void
    {
        $user = User::factory()->create();
        $user->assignRole('marketing');

        Sanctum::actingAs($user, [
            'marketing:read', 'marketing:write', 'campaigns:write',
        ]);

        $response = $this->getJson('/api/v1/marketing/campaigns');

        $response->assertStatus(200);
    }

    public function test_webshop_can_only_write_stock_movements(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user, ['stock:write']);

        $product = Product::factory()->create();

        $response = $this->postJson('/api/v1/stock/movements', [
            'product_id' => $product->id,
            'movement_type' => 'webshop_sales',
            'quantity' => 5,
        ]);

        $response->assertStatus(201);
    }

    public function test_webshop_cannot_read_clients(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user, ['stock:write']);

        $response = $this->getJson('/api/v1/clients');

        $response->assertStatus(403);
    }

    public function test_admin_has_all_access(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        Sanctum::actingAs($user, ['*']);

        $response = $this->getJson('/api/v1/clients');

        $response->assertStatus(200);

        $response = $this->getJson('/api/v1/approvals');

        $response->assertStatus(200);
    }
}
