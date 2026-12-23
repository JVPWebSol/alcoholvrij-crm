<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

#[Signature('products:sync-mainsite')]
#[Description('Sync products from the main site API into the CRM')]
class SyncMainSiteProducts extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $baseUrl = config('services.main_site.base_url');
        $token = config('services.main_site.api_token');

        if (empty($baseUrl)) {
            $this->components->error('MAIN_SITE_API_URL is not configured.');
            return 1;
        }

        if (empty($token)) {
            $this->components->error('MAIN_SITE_API_TOKEN is not configured.');
            return 1;
        }

        $this->components->info("Fetching products from {$baseUrl}/api/v1/crm-products...");

        try {
            $response = Http::timeout(60)
                ->withToken($token)
                ->get("{$baseUrl}/api/v1/crm-products");

            if (! $response->successful()) {
                $this->components->error(
                    "API request failed with status {$response->status()}: {$response->body()}"
                );
                return 1;
            }

            $data = $response->json();
            $products = $data['data'] ?? [];

            if (empty($products)) {
                $this->components->warn('No products returned from the main site API.');
                return 0;
            }

            $this->components->info("Received " . count($products) . " products. Starting sync...");

            $created = 0;
            $updated = 0;
            $skipped = 0;
            $errors = 0;

            foreach ($products as $productData) {
                try {
                    $sku = $productData['sku'] ?? null;
                    $name = $productData['name'] ?? null;

                    if (empty($sku) || empty($name)) {
                        $skipped++;
                        $this->components->warn(
                            "  [skipped] Missing SKU or name: " . json_encode($productData)
                        );
                        continue;
                    }

                    // Use SKU as the unique identifier for upsert
                    $product = Product::where('sku', $sku)->first();

                    $productAttributes = [
                        'name' => $name,
                        'brand' => $productData['brand'] ?? null,
                        'category' => $productData['category'] ?? null,
                        'supplier' => null, // Not available from main site API
                        'packaging' => null, // Not available from main site API
                        'purchase_price' => 0, // NOT NULL in DB; main site doesn't expose purchase price
                        'sales_price' => (float) ($productData['price'] ?? 0),
                        'base_unit' => 'bottle',
                        'unit_conversion_factor' => 1,
                        'shelf_life_days' => null,
                        'safety_stock' => 0,
                        'notes' => $productData['description'] ?? null,
                    ];

                    if ($product) {
                        $product->update($productAttributes);
                        $updated++;
                        $this->components->info("  [updated] SKU: {$sku} - {$name}");
                    } else {
                        Product::create(array_merge($productAttributes, ['sku' => $sku]));
                        $created++;
                        $this->components->info("  [created] SKU: {$sku} - {$name}");
                    }
                } catch (\Throwable $e) {
                    $errors++;
                    $skuDisplay = $productData['sku'] ?? 'unknown';
                    $this->components->error(
                        "  [error] SKU: {$skuDisplay} - {$e->getMessage()}"
                    );
                    Log::error('Product sync error', [
                        'sku' => $skuDisplay,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ]);
                }
            }

            $this->components->info("\nSync complete!");
            $this->components->info("Products created: {$created}");
            $this->components->info("Products updated: {$updated}");
            $this->components->info("Products skipped: {$skipped}");
            $this->components->info("Errors: {$errors}");

            return $errors > 0 ? 1 : 0;
        } catch (\Throwable $e) {
            $this->components->error("Sync failed: {$e->getMessage()}");
            Log::error('Product sync failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return 1;
        }
    }
}
