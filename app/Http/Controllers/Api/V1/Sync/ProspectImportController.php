<?php

namespace App\Http\Controllers\Api\V1\Sync;

use App\Http\Controllers\Controller;
use App\Models\Prospect;
use App\Models\Task;
use App\Models\Appointment;
use App\Models\Transcript;
use App\Models\User;
use App\Services\ProspectEnrichmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

class ProspectImportController extends Controller
{
    private const SOURCE_MAP = [
        'Cold calling' => 'cold_calling',
        'Via via contact' => 'via_via_contact',
        'Gekende interesse' => 'gekende_interesse',
        'Ons gecontacteerd' => 'ons_gecontacteerd',
        'Bestaande klant' => 'bestaande_klant',
        'Verloren klant' => 'verloren_klant',
        'Beurs contact' => 'beurs_contact',
        'Prospectie gedaan' => 'prospectie_gedaan',
    ];

    private const PIPELINE_STATUS_MAP = [
        'Te contacteren' => 'te_contacteren',
        'Geen feedback' => 'geen_feedback',
        'Geen interesse' => 'geen_interesse',
        'Geen afspraak' => 'geen_afspraak',
        'Mail gestuurd' => 'mail_gestuurd',
        'Afspraak' => 'afspraak',
        'Opnieuw contacteren' => 'opnieuw_contacteren',
        'Follow up plannen' => 'follow_up_plannen',
        'Reeds klant' => 'reeds_klant',
        '' => 'nieuw',
    ];

    private const TYPE_MAP = [
        'Bar/Café' => 'bar_cafe',
        'Restaurant/Brasserie' => 'restaurant_brasserie',
        'Hotel(s)' => 'hotel',
        'Event locatie/feestzaal' => 'event_location',
        'Drankenhandel' => 'drinks_trade',
        'Groothandel' => 'wholesale',
        'Webshop' => 'webshop',
        'Overheid' => 'government',
        'Cateraar/traiteur' => 'caterer_traiteur',
        'Overige' => 'other',
    ];

    private const FOLLOW_UP_STATUS_MAP = [
        'Geen actie' => 'open',
        'Geen interesse' => 'completed',
        'Afspraak' => 'completed',
        'Opnieuw contacteren' => 'open',
        'Follow up plannen' => 'open',
        'Mail gestuurd' => 'completed',
        '' => 'open',
    ];

    /**
     * Import prospects from a remote source.
     *
     * Accepts either a parsed JSON array of prospects or raw CSV content.
     * The external agent is responsible for parsing the CSV file and POSTing
     * the structured data to this endpoint.
     *
     * Idempotency: provide an `idempotency_key` to safely retry imports
     * without creating duplicate records.
     *
     * Request body (JSON array):
     * {
     *   "idempotency_key": "optional-unique-key",
     *   "responsible_sales_id": 1,
     *   "prospects": [
     *     {
     *       "Klant": "De Gulden Kroeg",
     *       "Plaats": "Antwerpen",
     *       "Soort": "Cold calling",
     *       "Status": "Te contacteren",
     *       "Type": "Bar/Café",
     *       "Wie?": "Jan Pieters",
     *       "Telefoon": "03 123 45 67",
     *       "Email": "info@deguldenkroeg.be",
     *       "Leverancier": null,
     *       "Datum eerste contact": "15/01/2026",
     *       "Eerste feedback": "Geïnteresseerd in aanbod",
     *       "Datum 2e contact": null,
     *       "Datum afspraak": null,
     *       "Datum follow up": null,
     *       "Status follow up": null,
     *       "Follow up": null
     *     }
     *   ]
     * }
     *
     * Or raw CSV (semicolon-delimited, same format as the console command):
     * {
     *   "idempotency_key": "optional-unique-key",
     *   "responsible_sales_id": 1,
     *   "csv_content": "Klant;Plaats;Soort;Status;Type;Wie?;Telefoon;Email;Leverancier;Datum eerste contact;Eerste feedback;Datum 2e contact;Datum afspraak;Datum follow up;Status follow up;Follow up\nDe Gulden Kroeg;Antwerpen;Cold calling;Te contacteren;Bar/Café;Jan Pieters;03 123 45 67;info@deguldenkroeg.be;;15/01/2026;Geïnteresseerd in aanbod;;;;;"
     * }
     */
    public function import(Request $request)
    {
        $validated = $request->validate([
            'idempotency_key' => 'nullable|string|unique:billit_sync_logs,idempotency_key',
            'responsible_sales_id' => 'nullable|exists:users,id',
            'prospects' => 'nullable|array',
            'prospects.*' => 'array',
            'csv_content' => 'nullable|string',
        ]);

        // Must provide either prospects array or csv_content
        if (empty($validated['prospects']) && empty($validated['csv_content'])) {
            return response()->json([
                'error' => 'Either "prospects" array or "csv_content" is required.',
            ], 422);
        }

        $idempotencyKey = $validated['idempotency_key'] ?? Str::uuid()->toString();
        $responsibleSalesId = $validated['responsible_sales_id'] ?? null;

        $log = \App\Models\BillitSyncLog::create([
            'idempotency_key' => $idempotencyKey,
            'started_at' => now(),
            'clients_created' => 0,
            'clients_updated' => 0,
            'clients_skipped' => 0,
            'invoices_created' => 0,
            'invoices_updated' => 0,
            'invoices_skipped' => 0,
            'credit_notes_created' => 0,
            'credit_notes_updated' => 0,
            'credit_notes_skipped' => 0,
            'invoice_lines_created' => 0,
            'invoice_lines_updated' => 0,
            'invoice_lines_skipped' => 0,
            'products_created' => 0,
            'products_updated' => 0,
            'products_skipped' => 0,
            'errors_count' => 0,
            'error_details' => [],
        ]);

        // Parse CSV content into prospects array if provided
        $rows = [];
        if (!empty($validated['csv_content'])) {
            $rows = $this->parseCsvContent($validated['csv_content']);
        } elseif (!empty($validated['prospects'])) {
            $rows = $validated['prospects'];
        }

        $errors = [];
        $imported = 0;
        $skipped = 0;
        $enriched = 0;
        $matchedByWie = 0;

        $enrichmentService = app(ProspectEnrichmentService::class);

        try {
            DB::transaction(function () use ($rows, $responsibleSalesId, $enrichmentService, $log, &$errors, &$imported, &$skipped, &$enriched, &$matchedByWie) {
                foreach ($rows as $row) {
                    try {
                        $company = trim($row['Klant'] ?? '');
                        $city = trim($row['Plaats'] ?? '');
                        $source = trim($row['Soort'] ?? '');
                        $status = trim($row['Status'] ?? '');
                        $type = trim($row['Type'] ?? '');
                        $contactPerson = trim($row['Wie?'] ?? '');
                        $phone = trim($row['Telefoon'] ?? '');
                        $email = trim($row['Email'] ?? '');
                        $supplier = trim($row['Leverancier'] ?? null);

                        if (empty($company)) {
                            $skipped++;
                            continue;
                        }

                        // Check for duplicate by company name AND city
                        if (Prospect::where('company', $company)
                            ->whereJsonContains('enrichment->csv_city', $city)
                            ->exists()) {
                            $skipped++;
                            continue;
                        }

                        // Determine responsible sales: match by 'Wie?' column name, fallback to selected sales rep
                        $resolvedSalesId = $responsibleSalesId;

                        if (!empty($contactPerson)) {
                            $matchedUser = User::where('name', 'LIKE', "%{$contactPerson}%")
                                ->orWhere('name', 'LIKE', "{$contactPerson}%")
                                ->first();

                            if ($matchedUser) {
                                $resolvedSalesId = $matchedUser->id;
                                $matchedByWie++;
                            }
                        }

                        // Map Dutch CSV values to database keys
                        $mappedSource = self::SOURCE_MAP[$source] ?? null;
                        $mappedPipelineStatus = self::PIPELINE_STATUS_MAP[$status] ?? null;
                        $mappedType = self::TYPE_MAP[$type] ?? null;

                        $prospect = Prospect::create([
                            'name' => $company,
                            'company' => $company,
                            'type' => $mappedType,
                            'phone' => $phone,
                            'email' => $email,
                            'source' => $mappedSource,
                            'pipeline_status' => $mappedPipelineStatus,
                            'target_group' => null,
                            'responsible_sales' => $resolvedSalesId,
                            'supplier' => $supplier,
                            'city' => $city,
                            'enrichment' => [
                                'csv_city' => $city,
                                'csv_status' => $status,
                                'csv_contact_person' => $contactPerson,
                                'csv_source' => $source,
                                'csv_type' => $type,
                            ],
                        ]);

                        // Create child records based on CSV action columns

                        // 1. Task — First contact
                        $firstContactDate = $this->parseCsvDate($row['Datum eerste contact'] ?? null);
                        $firstFeedback = trim($row['Eerste feedback'] ?? null);
                        if ($firstContactDate) {
                            Task::create([
                                'prospect_id' => $prospect->id,
                                'title' => 'Eerste contact',
                                'type' => 'prospecting',
                                'status' => 'completed',
                                'assigned_to' => $resolvedSalesId,
                                'due_at' => $firstContactDate . ' 09:00:00',
                                'completed_at' => $firstContactDate . ' 09:00:00',
                                'notes' => $firstFeedback,
                            ]);
                        }

                        // 2. Task — Second contact
                        $secondContactDate = $this->parseCsvDate($row['Datum 2e contact'] ?? null);
                        if ($secondContactDate) {
                            Task::create([
                                'prospect_id' => $prospect->id,
                                'title' => 'Tweede contact',
                                'type' => 'prospecting',
                                'status' => 'completed',
                                'assigned_to' => $resolvedSalesId,
                                'due_at' => $secondContactDate . ' 09:00:00',
                                'completed_at' => $secondContactDate . ' 09:00:00',
                                'notes' => null,
                            ]);
                        }

                        // 3. Appointment
                        $appointmentDate = $this->parseCsvDate($row['Datum afspraak'] ?? null);
                        if ($appointmentDate) {
                            Appointment::create([
                                'prospect_id' => $prospect->id,
                                'title' => 'Afspraak',
                                'sales_rep' => $resolvedSalesId,
                                'starts_at' => $appointmentDate . ' 09:00:00',
                                'ends_at' => null,
                                'status' => 'scheduled',
                                'google_event_id' => null,
                                'notes' => null,
                            ]);
                        }

                        // 4. Task — Follow-up
                        $followUpDate = $this->parseCsvDate($row['Datum follow up'] ?? null);
                        if ($followUpDate) {
                            Task::create([
                                'prospect_id' => $prospect->id,
                                'title' => 'Follow up',
                                'type' => 'auto_followup',
                                'status' => $this->mapFollowUpStatus($row['Status follow up'] ?? null),
                                'assigned_to' => $resolvedSalesId,
                                'due_at' => $followUpDate . ' 09:00:00',
                                'completed_at' => $followUpDate . ' 09:00:00',
                                'notes' => trim($row['Follow up'] ?? null),
                            ]);
                        }

                        // 5. Transcript
                        $firstFeedback = trim($row['Eerste feedback'] ?? null);
                        if ($firstFeedback) {
                            Transcript::create([
                                'prospect_id' => $prospect->id,
                                'transcript_text' => $firstFeedback,
                                'source' => 'call',
                                'audio_file_path' => null,
                            ]);
                        }

                        // Enrich with Google Places data
                        $placeData = $enrichmentService->searchPlace($company, $city);

                        if ($placeData) {
                            $updateData = [
                                'enrichment' => array_merge(
                                    $prospect->enrichment,
                                    ['google_places' => $placeData]
                                ),
                            ];

                            if (empty($phone) && !empty($placeData['google_phone'])) {
                                $updateData['phone'] = $placeData['google_phone'];
                            }

                            if (empty($mappedType) && !empty($placeData['google_types'])) {
                                $googleTypeKey = $enrichmentService->mapGooglePlaceTypeToProspectType($placeData['google_types']);
                                if ($googleTypeKey) {
                                    $updateData['type'] = $googleTypeKey;
                                }
                            }

                            $googleCity = $this->extractCityFromAddress($placeData['google_formatted_address'] ?? null);
                            if ($googleCity && empty($city)) {
                                $updateData['city'] = $googleCity;
                            }

                            $prospect->update($updateData);
                            $enriched++;
                        }

                        $imported++;
                    } catch (\Exception $e) {
                        $skipped++;
                        $errors[] = 'Prospect import error for "' . ($row['Klant'] ?? 'unknown') . '": ' . $e->getMessage();
                    }
                }
            });
        } catch (\Exception $e) {
            $errors[] = $e->getMessage();
        }

        $log->update([
            'completed_at' => now(),
            'errors_count' => count($errors),
            'error_details' => $errors,
        ]);

        return response()->json([
            'idempotency_key' => $idempotencyKey,
            'status' => 'completed',
            'summary' => [
                'imported' => $imported,
                'skipped' => $skipped,
                'enriched' => $enriched,
                'matched_by_wie' => $matchedByWie,
            ],
            'log' => $log->fresh(),
        ]);
    }

    /**
     * Parse semicolon-delimited CSV content string into an array of records.
     */
    private function parseCsvContent(string $csvContent): array
    {
        $rows = [];
        $handle = fopen('php://temp', 'r+');
        if (!$handle) {
            return $rows;
        }

        fwrite($handle, $csvContent);
        rewind($handle);

        $headers = fgetcsv($handle, 0, ';');
        if ($headers === false) {
            fclose($handle);

            return $rows;
        }

        $headers = array_map(fn ($h) => trim($h), $headers);
        if (!empty($headers[0])) {
            $headers[0] = ltrim($headers[0], "\xEF\xBB\xBF");
        }

        while (($row = fgetcsv($handle, 0, ';')) !== false) {
            if (count($row) === 1 && trim($row[0]) === '') {
                continue;
            }

            $record = [];
            foreach ($headers as $index => $header) {
                $record[$header] = $row[$index] ?? null;
            }
            $rows[] = $record;
        }

        fclose($handle);

        return $rows;
    }

    /**
     * Extract city/gemeente from a Google Places formatted address.
     */
    private function extractCityFromAddress(?string $address): ?string
    {
        if (empty($address)) {
            return null;
        }

        if (preg_match('/\b\d{4}\s+(.+)$/', $address, $matches)) {
            return trim($matches[1]);
        }

        return null;
    }

    /**
     * Parse a CSV date string (d/m/Y) to Y-m-d format.
     */
    private function parseCsvDate(?string $value): ?string
    {
        if (empty($value)) {
            return null;
        }
        $date = Carbon::createFromFormat('d/m/Y', trim($value));
        return $date ? $date->format('Y-m-d') : null;
    }

    /**
     * Map Dutch follow-up status to internal status value.
     */
    private function mapFollowUpStatus(?string $status): string
    {
        return self::FOLLOW_UP_STATUS_MAP[$status] ?? 'open';
    }
}
