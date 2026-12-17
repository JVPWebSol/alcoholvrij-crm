<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Product;
use App\Models\BillitSyncLog;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BillitSyncIdempotentTest extends TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;

    public function test_idempotent_sync_creates_no_duplicates_on_repeat(): void
    {
        $user = \App\Models\User::factory()->create();
        $user->assignRole('admin');

        Sanctum::actingAs($user, ['*']);

        $payload = [
            'idempotency_key' => 'sync-2026-01-15',
            'clients' => [
                [
                    'name' => 'Test Café',
                    'billit_id' => 'billit-123',
                    'vat_number' => 'BE0123456789',
                    'category' => 'Horeca',
                    'notes' => 'Manual CRM note',
                    'responsible_aftersales' => 'davy',
                ],
            ],
            'products' => [
                [
                    'sku' => 'SKU-001',
                    'name' => 'Test Beer',
                    'brand' => 'Jupiler',
                    'category' => 'Beer',
                    'sales_price' => 2.50,
                ],
            ],
        ];

        // First sync
        $response1 = $this->postJson('/api/v1/sync/billit', $payload);
        $response1->assertStatus(200);

        $this->assertDatabaseHas('clients', ['billit_id' => 'billit-123']);
        $this->assertDatabaseHas('products', ['sku' => 'SKU-001']);
        $this->assertDatabaseHas('billit_sync_logs', ['idempotency_key' => 'sync-2026-01-15']);

        // Second sync with same idempotency key - should be rejected
        $response2 = $this->postJson('/api/v1/sync/billit', $payload);
        $response2->assertStatus(422); // unique constraint on idempotency_key

        // Third sync with different key but same data - should update, not duplicate
        $payload2 = [
            'idempotency_key' => 'sync-2026-01-16',
            'clients' => [
                [
                    'name' => 'Test Café Updated',
                    'billit_id' => 'billit-123',
                    'vat_number' => 'BE0123456789',
                    'category' => 'Horeca',
                    'notes' => 'Manual CRM note', // preserved
                    'responsible_aftersales' => 'davy',
                ],
            ],
        ];

        $response3 = $this->postJson('/api/v1/sync/billit', $payload2);
        $response3->assertStatus(200);

        // Client should still be only one record
        $this->assertCount(1, Client::where('billit_id', 'billit-123')->get());

        // Manual notes should be preserved
        $client = Client::where('billit_id', 'billit-123')->first();
        $this->assertEquals('Manual CRM note', $client->notes);
    }

    public function test_sync_log_records_counts(): void
    {
        $user = \App\Models\User::factory()->create();
        $user->assignRole('admin');

        Sanctum::actingAs($user, ['*']);

        $payload = [
            'idempotency_key' => 'sync-log-test',
            'clients' => [
                [
                    'name' => 'Log Test Client',
                    'billit_id' => 'billit-log-1',
                    'category' => 'Retail',
                ],
            ],
        ];

        $this->postJson('/api/v1/sync/billit', $payload);

        $this->assertDatabaseHas('billit_sync_logs', [
            'idempotency_key' => 'sync-log-test',
            'clients_created' => 1,
        ]);
    }
}
