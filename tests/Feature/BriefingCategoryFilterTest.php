<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientCategory;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BriefingCategoryFilterTest extends TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'admin']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'sales-davy']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'sales-cedric']);
    }

    private function createClientWithCategory(string $name, ?ClientCategory $category, string $responsibleAftersales = 'davy'): Client
    {
        return Client::factory()->create([
            'name' => $name,
            'is_active' => true,
            'client_category_id' => $category?->id,
            'responsible_aftersales' => $responsibleAftersales,
        ]);
    }

    /** @test */
    public function test_briefing_daily_clients_filter_by_client_category_id(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $categoryA = ClientCategory::create(['name' => 'Horeca', 'slug' => 'horeca']);
        $categoryB = ClientCategory::create(['name' => 'Retail', 'slug' => 'retail']);

        $clientA = $this->createClientWithCategory('Client A', $categoryA, 'davy');
        $clientB = $this->createClientWithCategory('Client B', $categoryB, 'davy');
        $clientC = $this->createClientWithCategory('Client C', null, 'davy'); // no category

        Sanctum::actingAs($admin, ['briefing:read']);

        $response = $this->getJson('/api/v1/briefing/daily?sections=clients&client_category_id=' . $categoryA->id);

        $response->assertStatus(200);
        $clients = $response->json('data.clients');
        $this->assertCount(1, $clients);
        $this->assertEquals($clientA->id, $clients[0]['id']);
        $this->assertEquals($categoryA->id, $clients[0]['client_category_id']);
    }

    /** @test */
    public function test_briefing_daily_clients_filter_by_client_category_id_excludes_others(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $categoryA = ClientCategory::create(['name' => 'Horeca', 'slug' => 'horeca']);
        $categoryB = ClientCategory::create(['name' => 'Retail', 'slug' => 'retail']);

        $clientA = $this->createClientWithCategory('Client A', $categoryA, 'davy');
        $clientB = $this->createClientWithCategory('Client B', $categoryB, 'davy');

        Sanctum::actingAs($admin, ['briefing:read']);

        $response = $this->getJson('/api/v1/briefing/daily?sections=clients&client_category_id=' . $categoryA->id);

        $response->assertStatus(200);
        $clients = $response->json('data.clients');
        $this->assertCount(1, $clients);
        $this->assertEquals($clientA->id, $clients[0]['id']);
        $this->assertNotEquals($clientB->id, $clients[0]['id']);
    }

    /** @test */
    public function test_briefing_daily_clients_filter_by_client_category_id_multiple(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $categoryA = ClientCategory::create(['name' => 'Horeca', 'slug' => 'horeca']);
        $categoryB = ClientCategory::create(['name' => 'Retail', 'slug' => 'retail']);
        $categoryC = ClientCategory::create(['name' => 'Wholesale', 'slug' => 'wholesale']);

        $clientA = $this->createClientWithCategory('Client A', $categoryA, 'davy');
        $clientB = $this->createClientWithCategory('Client B', $categoryB, 'davy');
        $clientC = $this->createClientWithCategory('Client C', $categoryC, 'davy');

        Sanctum::actingAs($admin, ['briefing:read']);

        // Fetch categories A and B together (comma-separated)
        $response = $this->getJson('/api/v1/briefing/daily?sections=clients&client_category_id=' . $categoryA->id . ',' . $categoryB->id);

        $response->assertStatus(200);
        $clients = $response->json('data.clients');
        $this->assertCount(2, $clients);
        $returnedIds = collect($clients)->pluck('id')->toArray();
        $this->assertContains($clientA->id, $returnedIds);
        $this->assertContains($clientB->id, $returnedIds);
        $this->assertNotContains($clientC->id, $returnedIds);
    }

    /** @test */
    public function test_briefing_daily_clients_filter_by_category_name(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $categoryA = ClientCategory::create(['name' => 'Horeca', 'slug' => 'horeca']);
        $categoryB = ClientCategory::create(['name' => 'Retail', 'slug' => 'retail']);

        $clientA = $this->createClientWithCategory('Client A', $categoryA, 'davy');
        $clientB = $this->createClientWithCategory('Client B', $categoryB, 'davy');

        Sanctum::actingAs($admin, ['briefing:read']);

        $response = $this->getJson('/api/v1/briefing/daily?sections=clients&category_name=Horeca');

        $response->assertStatus(200);
        $clients = $response->json('data.clients');
        $this->assertCount(1, $clients);
        $this->assertEquals($clientA->id, $clients[0]['id']);
    }

    /** @test */
    public function test_briefing_daily_clients_filter_by_client_category_id_and_category_name_together(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $categoryA = ClientCategory::create(['name' => 'Horeca', 'slug' => 'horeca']);
        $categoryB = ClientCategory::create(['name' => 'Retail', 'slug' => 'retail']);

        $clientA = $this->createClientWithCategory('Client A', $categoryA, 'davy');
        $clientB = $this->createClientWithCategory('Client B', $categoryB, 'davy');

        Sanctum::actingAs($admin, ['briefing:read']);

        // Both filters must match (AND logic)
        $response = $this->getJson('/api/v1/briefing/daily?sections=clients&client_category_id=' . $categoryA->id . '&category_name=Horeca');

        $response->assertStatus(200);
        $clients = $response->json('data.clients');
        $this->assertCount(1, $clients);
        $this->assertEquals($clientA->id, $clients[0]['id']);
    }

    /** @test */
    public function test_briefing_daily_clients_filter_by_category_name_no_match(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $categoryA = ClientCategory::create(['name' => 'Horeca', 'slug' => 'horeca']);

        $this->createClientWithCategory('Client A', $categoryA, 'davy');

        Sanctum::actingAs($admin, ['briefing:read']);

        $response = $this->getJson('/api/v1/briefing/daily?sections=clients&category_name=NonExistent');

        $response->assertStatus(200);
        $clients = $response->json('data.clients');
        $this->assertCount(0, $clients);
    }

    /** @test */
    public function test_briefing_daily_clients_without_new_filters_unchanged(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $clientA = $this->createClientWithCategory('Client A', null, 'davy');
        $clientB = $this->createClientWithCategory('Client B', null, 'cedric');

        Sanctum::actingAs($admin, ['briefing:read']);

        $response = $this->getJson('/api/v1/briefing/daily?sections=clients');

        $response->assertStatus(200);
        $clients = $response->json('data.clients');
        $this->assertCount(2, $clients);
        $returnedIds = collect($clients)->pluck('id')->toArray();
        $this->assertContains($clientA->id, $returnedIds);
        $this->assertContains($clientB->id, $returnedIds);
    }

    /** @test */
    public function test_briefing_daily_clients_excludes_inactive_clients(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $categoryA = ClientCategory::create(['name' => 'Horeca', 'slug' => 'horeca']);

        $activeClient = $this->createClientWithCategory('Active Client', $categoryA, 'davy');
        Client::factory()->create([
            'name' => 'Inactive Client',
            'is_active' => false,
            'client_category_id' => $categoryA->id,
            'responsible_aftersales' => 'davy',
        ]);

        Sanctum::actingAs($admin, ['briefing:read']);

        $response = $this->getJson('/api/v1/briefing/daily?sections=clients&client_category_id=' . $categoryA->id);

        $response->assertStatus(200);
        $clients = $response->json('data.clients');
        $this->assertCount(1, $clients);
        $this->assertEquals($activeClient->id, $clients[0]['id']);
    }

    /** @test */
    public function test_briefing_daily_clients_exclude_client_category_id(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $categoryA = ClientCategory::create(['name' => 'Horeca', 'slug' => 'horeca']);
        $categoryB = ClientCategory::create(['name' => 'Retail', 'slug' => 'retail']);
        $categoryC = ClientCategory::create(['name' => 'Wholesale', 'slug' => 'wholesale']);

        $clientA = $this->createClientWithCategory('Client A', $categoryA, 'davy');
        $clientB = $this->createClientWithCategory('Client B', $categoryB, 'davy');
        $clientC = $this->createClientWithCategory('Client C', $categoryC, 'davy');

        Sanctum::actingAs($admin, ['briefing:read']);

        // Exclude category A (Horeca) - should return B and C
        $response = $this->getJson('/api/v1/briefing/daily?sections=clients&exclude_client_category_id=' . $categoryA->id);

        $response->assertStatus(200);
        $clients = $response->json('data.clients');
        $this->assertCount(2, $clients);
        $returnedIds = collect($clients)->pluck('id')->toArray();
        $this->assertNotContains($clientA->id, $returnedIds);
        $this->assertContains($clientB->id, $returnedIds);
        $this->assertContains($clientC->id, $returnedIds);
    }

    /** @test */
    public function test_briefing_daily_clients_exclude_client_category_id_multiple(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $categoryA = ClientCategory::create(['name' => 'Horeca', 'slug' => 'horeca']);
        $categoryB = ClientCategory::create(['name' => 'Retail', 'slug' => 'retail']);
        $categoryC = ClientCategory::create(['name' => 'Wholesale', 'slug' => 'wholesale']);

        $clientA = $this->createClientWithCategory('Client A', $categoryA, 'davy');
        $clientB = $this->createClientWithCategory('Client B', $categoryB, 'davy');
        $clientC = $this->createClientWithCategory('Client C', $categoryC, 'davy');

        Sanctum::actingAs($admin, ['briefing:read']);

        // Exclude categories A and B - should return only C
        $response = $this->getJson('/api/v1/briefing/daily?sections=clients&exclude_client_category_id=' . $categoryA->id . ',' . $categoryB->id);

        $response->assertStatus(200);
        $clients = $response->json('data.clients');
        $this->assertCount(1, $clients);
        $this->assertEquals($clientC->id, $clients[0]['id']);
    }

    /** @test */
    public function test_briefing_daily_clients_exclude_client_category_id_with_include(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $categoryA = ClientCategory::create(['name' => 'Horeca', 'slug' => 'horeca']);
        $categoryB = ClientCategory::create(['name' => 'Retail', 'slug' => 'retail']);
        $categoryC = ClientCategory::create(['name' => 'Wholesale', 'slug' => 'wholesale']);

        $clientA = $this->createClientWithCategory('Client A', $categoryA, 'davy');
        $clientB = $this->createClientWithCategory('Client B', $categoryB, 'davy');
        $clientC = $this->createClientWithCategory('Client C', $categoryC, 'davy');

        Sanctum::actingAs($admin, ['briefing:read']);

        // Include A and B, but exclude B - should return only A
        $response = $this->getJson('/api/v1/briefing/daily?sections=clients&client_category_id=' . $categoryA->id . ',' . $categoryB->id . '&exclude_client_category_id=' . $categoryB->id);

        $response->assertStatus(200);
        $clients = $response->json('data.clients');
        $this->assertCount(1, $clients);
        $this->assertEquals($clientA->id, $clients[0]['id']);
    }

    /** @test */
    public function test_briefing_daily_clients_response_has_valid_json_shape(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $categoryA = ClientCategory::create(['name' => 'Horeca', 'slug' => 'horeca']);

        $this->createClientWithCategory('Client A', $categoryA, 'davy');

        Sanctum::actingAs($admin, ['briefing:read']);

        $response = $this->getJson('/api/v1/briefing/daily?sections=clients&client_category_id=' . $categoryA->id);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'clients' => [
                    '*' => [
                        'id',
                        'name',
                        'client_category_id',
                        'responsible_aftersales',
                        'total_revenue',
                    ],
                ],
            ],
            'meta' => [
                'last_sync',
            ],
        ]);
    }
}
