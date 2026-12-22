<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Client;
use App\Models\Product;
use App\Models\Invoice;
use App\Models\Prospect;
use App\Models\Appointment;
use App\Models\Task;
use App\Models\StockMovement;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HermesE2ESmokeTest extends TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'admin']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'sales-davy']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'telemarketing']);
    }

    /**
     * E2E smoke test simulating Hermes agent flow:
     * 1. Hermes syncs Billit data (clients, products, invoices, invoice_lines)
     * 2. Webshop posts stock movement
     * 3. Sales rep creates appointment
     * 4. Sales rep logs visit report (creates task)
     * 5. Telemarketer logs call outcome
     * 6. Marketing creates campaign draft
     * 7. Admin retrieves management dashboard
     * 8. Daily briefing is generated
     */
    public function test_hermes_full_agent_flow(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $salesDavy = User::factory()->create(['email' => 'davy@alcoholvrij.be']);
        $salesDavy->assignRole('sales-davy');

        $telemarketer = User::factory()->create(['email' => 'cedric@alcoholvrij.be']);
        $telemarketer->assignRole('telemarketing');

        $webshop = User::factory()->create(['email' => 'webshop@alcoholvrij.be']);

        // ========================================================================
        // Step 1: Hermes syncs Billit data
        // ========================================================================
        Sanctum::actingAs($admin, ['*']);

        $syncPayload = [
            'idempotency_key' => 'hermes-e2e-sync-001',
            'clients' => [
                [
                    'name' => 'Café De Molen',
                    'billit_id' => 'billit-cafe-001',
                    'vat_number' => 'BE0123456789',
                    'category' => 'Horeca',
                    'notes' => 'Prefers early morning deliveries',
                    'responsible_aftersales' => 'davy',
                ],
            ],
            'products' => [
                [
                    'sku' => 'BEER-001',
                    'name' => 'Jupiler 33cl',
                    'brand' => 'Jupiler',
                    'category' => 'Beer',
                    'packaging' => 'bottle',
                    'sales_price' => 2.50,
                    'purchase_price' => 1.20,
                    'safety_stock' => 100,
                    'base_unit' => 'bottle',
                    'unit_conversion_factor' => 1.0,
                ],
            ],
            'invoices' => [
                [
                    'invoice_id' => 'INV-E2E-001',
                    'client_id' => 'billit-cafe-001',
                    'invoice_number' => 'INV-E2E-001',
                    'invoice_date' => '2026-01-15',
                    'shipment_date' => '2026-01-16',
                    'total_amount' => 250.00,
                    'total_vat' => 52.50,
                    'status' => 'paid',
                ],
            ],
            'invoice_lines' => [
                [
                    'invoice_id' => 'INV-E2E-001',
                    'product_sku' => 'BEER-001',
                    'description' => 'Jupiler 33cl x100',
                    'quantity' => 100,
                    'unit_price' => 2.50,
                    'line_total' => 250.00,
                    'vat_rate' => 21.00,
                ],
            ],
        ];

        $syncResponse = $this->postJson('/api/v1/sync/billit', $syncPayload);
        $syncResponse->assertStatus(200);

        $this->assertDatabaseHas('clients', ['billit_id' => 'billit-cafe-001']);
        $this->assertDatabaseHas('products', ['sku' => 'BEER-001']);
        $this->assertDatabaseHas('invoices', ['invoice_id' => 'INV-E2E-001']);
        $this->assertDatabaseHas('invoice_lines', ['product_sku' => 'BEER-001']);

        // ========================================================================
        // Step 2: Webshop posts stock movement (decrement on shipment)
        // ========================================================================
        Sanctum::actingAs($webshop, ['stock:write']);

        $product = Product::where('sku', 'BEER-001')->first();

        $movementResponse = $this->postJson('/api/v1/stock/movements', [
            'product_id' => $product->id,
            'movement_type' => 'webshop_sales',
            'quantity' => 10,
            'movement_date' => '2026-01-16',
            'reference' => 'WEB-ORDER-001',
            'notes' => 'Webshop order #1001',
        ]);

        $movementResponse->assertStatus(201);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'movement_type' => 'webshop_sales',
            'quantity' => -10,
        ]);

        // ========================================================================
        // Step 3: Sales rep creates appointment
        // ========================================================================
        Sanctum::actingAs($salesDavy, [
            'sales:read', 'sales:write', 'clients:read', 'appointments:read',
            'appointments:write', 'tasks:write',
        ]);

        $client = Client::where('billit_id', 'billit-cafe-001')->first();

        $appointmentResponse = $this->postJson('/api/v1/appointments', [
            'client_id' => $client->id,
            'sales_rep' => $salesDavy->id,
            'title' => 'Weekly stock review',
            'description' => 'Review stock levels and upcoming orders',
            'starts_at' => '2026-01-20 10:00:00',
            'ends_at' => '2026-01-20 11:00:00',
            'status' => 'scheduled',
            'google_event_id' => null, // Hermes will set this after booking in Google Calendar
            'notes' => 'Discuss Q1 ordering',
        ]);

        $appointmentResponse->assertStatus(201);
        $appointmentId = $appointmentResponse->json('id');

        $this->assertDatabaseHas('appointments', ['id' => $appointmentId]);
        $this->assertDatabaseHas('tasks', ['appointment_id' => $appointmentId]);

        // ========================================================================
        // Step 4: Hermes updates appointment with google_event_id
        // ========================================================================
        $updateResponse = $this->patchJson('/api/v1/appointments/' . $appointmentId, [
            'google_event_id' => 'google-event-12345',
            'status' => 'scheduled',
        ]);

        $updateResponse->assertStatus(200);
        $this->assertDatabaseHas('appointments', [
            'id' => $appointmentId,
            'google_event_id' => 'google-event-12345',
        ]);

        // ========================================================================
        // Step 5: Sales rep logs visit report (creates task)
        // ========================================================================
        $visitReportResponse = $this->postJson('/api/v1/clients/' . $client->id . '/visit-reports', [
            'notes' => 'Client happy with service, will increase order next month.',
            'type' => 'visit_report',
            'assigned_to' => $salesDavy->id,
            'due_at' => '2026-01-25',
        ]);

        $visitReportResponse->assertStatus(201);
        $this->assertDatabaseHas('tasks', [
            'client_id' => $client->id,
            'type' => 'visit_report',
            'status' => 'open',
        ]);

        // ========================================================================
        // Step 6: Telemarketer logs call outcome
        // ========================================================================
        Sanctum::actingAs($telemarketer, [
            'telemarketing:read', 'telemarketing:write', 'prospects:read', 'appointments:write',
        ]);

        $prospect = Prospect::factory()->create([
            'name' => 'New Restaurant Prospect',
            'company' => 'De Nieuwe Eetgelegenheid',
            'pipeline_status' => 'new',
            'score' => 85,
            'responsible_sales' => $salesDavy->id,
        ]);

        $callResponse = $this->postJson('/api/v1/telemarketing/calls', [
            'prospect_id' => $prospect->id,
            'outcome' => 'appointment_booked',
            'notes' => 'Interested in weekly beer delivery. Meeting scheduled.',
            'call_duration' => 420,
            'called_at' => '2026-01-17 14:30:00',
        ]);

        $callResponse->assertStatus(200);
        $this->assertDatabaseHas('prospects', [
            'id' => $prospect->id,
            'pipeline_status' => 'appointment',
        ]);

        // ========================================================================
        // Step 7: Admin retrieves management dashboard
        // ========================================================================
        Sanctum::actingAs($admin, ['*']);

        $dashboardResponse = $this->getJson('/api/v1/management/dashboard');
        $dashboardResponse->assertStatus(200);

        $weeklyResponse = $this->getJson('/api/v1/management/reports/weekly');
        $weeklyResponse->assertStatus(200);

        $anomaliesResponse = $this->getJson('/api/v1/management/anomalies');
        $anomaliesResponse->assertStatus(200);

        // ========================================================================
        // Step 8: Daily briefing is generated
        // ========================================================================
        Sanctum::actingAs($salesDavy, [
            'sales:read', 'briefing:read', 'clients:read', 'stock:read',
        ]);

        $briefingResponse = $this->getJson('/api/v1/briefing/daily?sections=overview,clients,stock,tasks,appointments');
        $briefingResponse->assertStatus(200);

        $sectionsResponse = $this->getJson('/api/v1/briefing/sections');
        $sectionsResponse->assertStatus(200);

        // ========================================================================
        // Step 9: Stock dashboard and alerts
        // ========================================================================
        $stockResponse = $this->getJson('/api/v1/stock');
        $stockResponse->assertStatus(200);

        $alertsResponse = $this->getJson('/api/v1/stock/alerts');
        $alertsResponse->assertStatus(200);

        // ========================================================================
        // Step 10: Verify idempotent re-sync doesn't duplicate
        // ========================================================================
        Sanctum::actingAs($admin, ['*']);

        $reSyncResponse = $this->postJson('/api/v1/sync/billit', [
            'idempotency_key' => 'hermes-e2e-sync-002',
            'clients' => [
                [
                    'name' => 'Café De Molen',
                    'billit_id' => 'billit-cafe-001',
                    'vat_number' => 'BE0123456789',
                    'category' => 'Horeca',
                    'notes' => 'Prefers early morning deliveries', // manual note preserved
                    'responsible_aftersales' => 'davy',
                ],
            ],
        ]);

        $reSyncResponse->assertStatus(200);
        $this->assertCount(1, Client::where('billit_id', 'billit-cafe-001')->get());

        $client = Client::where('billit_id', 'billit-cafe-001')->first();
        $this->assertEquals('Prefers early morning deliveries', $client->notes);
    }
}
