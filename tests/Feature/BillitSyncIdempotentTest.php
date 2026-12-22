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

    protected function setUp(): void
    {
        parent::setUp();

        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'admin']);
    }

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

    public function test_invoice_lines_are_idempotent_on_repeat_sync(): void
    {
        $user = \App\Models\User::factory()->create();
        $user->assignRole('admin');

        Sanctum::actingAs($user, ['*']);

        // Create a client and invoice first
        $client = Client::factory()->create(['billit_id' => 'billit-client-1']);
        $invoice = \App\Models\Invoice::factory()->create([
            'client_id' => $client->id,
            'invoice_id' => 'INV-001',
        ]);

        $product = Product::factory()->create(['sku' => 'SKU-001']);

        $payload = [
            'idempotency_key' => 'sync-invoice-lines-1',
            'clients' => [
                [
                    'name' => 'Test Client',
                    'billit_id' => 'billit-client-1',
                    'category' => 'Horeca',
                ],
            ],
            'invoices' => [
                [
                    'invoice_id' => 'INV-001',
                    'client_id' => 'billit-client-1',
                    'invoice_number' => 'INV-001',
                    'invoice_date' => '2026-01-15',
                    'total_amount' => 100.00,
                    'status' => 'paid',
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
            'invoice_lines' => [
                [
                    'invoice_id' => 'INV-001',
                    'product_sku' => 'SKU-001',
                    'description' => 'Test Beer 33cl',
                    'quantity' => 10,
                    'unit_price' => 2.50,
                    'line_total' => 25.00,
                    'vat_rate' => 21.00,
                ],
            ],
        ];

        // First sync
        $response1 = $this->postJson('/api/v1/sync/billit', $payload);
        $response1->assertStatus(200);

        $this->assertDatabaseHas('invoice_lines', [
            'product_sku' => 'SKU-001',
            'quantity' => 10,
        ]);

        // Second sync with same data but different idempotency key - should not duplicate lines
        $payload2 = [
            'idempotency_key' => 'sync-invoice-lines-2',
            'clients' => [
                [
                    'name' => 'Test Client',
                    'billit_id' => 'billit-client-1',
                    'category' => 'Horeca',
                ],
            ],
            'invoices' => [
                [
                    'invoice_id' => 'INV-001',
                    'client_id' => 'billit-client-1',
                    'invoice_number' => 'INV-001',
                    'invoice_date' => '2026-01-15',
                    'total_amount' => 100.00,
                    'status' => 'paid',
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
            'invoice_lines' => [
                [
                    'invoice_id' => 'INV-001',
                    'product_sku' => 'SKU-001',
                    'description' => 'Test Beer 33cl',
                    'quantity' => 10,
                    'unit_price' => 2.50,
                    'line_total' => 25.00,
                    'vat_rate' => 21.00,
                ],
            ],
        ];

        $response2 = $this->postJson('/api/v1/sync/billit', $payload2);
        $response2->assertStatus(200);

        // Should still be only one invoice line
        $this->assertCount(1, \App\Models\InvoiceLine::where('product_sku', 'SKU-001')->get());
    }
}
