<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\Prospect;
use App\Models\Task;
use App\Models\Transcript;
use App\Models\User;
use App\Services\ProspectEnrichmentService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('prospects:import {file? : Path to the prospect CSV file} {--responsible-sales= : ID of the responsible sales user}')]
#[Description('Import prospects from CSV and enrich with Google Places data')]
class ImportProspects extends Command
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
        '' => 'nieuw', // Default when Status is empty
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

    public function handle(): int
    {
        $filePath = $this->argument('file');

        if (!$filePath) {
            $filePath = $this->ask('Enter the path to the prospect CSV file');
        }

        if (!file_exists($filePath)) {
            $this->error("File not found: {$filePath}");

            return 1;
        }

        $responsibleSalesId = $this->option('responsible-sales');

        $this->info("Importing prospects from: {$filePath}");

        $rows = $this->parseCsv($filePath);

        $this->info("Found " . count($rows) . " rows in the CSV file.");

        $imported = 0;
        $skipped = 0;
        $enriched = 0;
        $matchedByWie = 0;

        foreach ($rows as $row) {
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

            // 1. Task — First contact (if Datum eerste contact present)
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

            // 2. Task — Second contact (if Datum 2e contact present)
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

            // 3. Appointment (if Datum afspraak present)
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

            // 4. Task — Follow-up (if Datum follow up present)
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

            // 5. Transcript (if Eerste feedback present)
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
            $enrichmentService = app(ProspectEnrichmentService::class);
            $placeData = $enrichmentService->searchPlace($company, $city);

            if ($placeData) {
                $updateData = [
                    'enrichment' => array_merge(
                        $prospect->enrichment,
                        ['google_places' => $placeData]
                    ),
                ];

                // Map Google Places phone to prospect phone if not already set
                if (empty($phone) && !empty($placeData['google_phone'])) {
                    $updateData['phone'] = $placeData['google_phone'];
                }

                // Map Google Places type to prospect type if prospect type is empty
                if (empty($mappedType) && !empty($placeData['google_types'])) {
                    $googleTypeKey = $enrichmentService->mapGooglePlaceTypeToProspectType($placeData['google_types']);
                    if ($googleTypeKey) {
                        $updateData['type'] = $googleTypeKey;
                    }
                }

                // Extract city/gemeente from Google Places formatted address
                $googleCity = $this->extractCityFromAddress($placeData['google_formatted_address'] ?? null);
                if ($googleCity && empty($city)) {
                    $updateData['city'] = $googleCity;
                }

                $prospect->update($updateData);
                $enriched++;
            }

            $imported++;
        }

        $this->info("Import complete:");
        $this->info("  - Imported: {$imported}");
        $this->info("  - Skipped (duplicates/empty): {$skipped}");
        $this->info("  - Enriched with Google Places: {$enriched}");
        $this->info("  - Matched by 'Wie?' column: {$matchedByWie}");

        return 0;
    }

    /**
     * Extract city/gemeente from a Google Places formatted address.
     * Belgian addresses typically end with the postal code and city name.
     * Example: "Korte Meer 49, 2000 Antwerpen" -> "Antwerpen"
     */
    private function extractCityFromAddress(?string $address): ?string
    {
        if (empty($address)) {
            return null;
        }

        // Belgian address format: street, postal_code city
        // Try to extract the city after the 4-digit postal code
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
        $date = \DateTime::createFromFormat('d/m/Y', trim($value));
        return $date ? $date->format('Y-m-d') : null;
    }

    /**
     * Map Dutch follow-up status to internal status value.
     */
    private function mapFollowUpStatus(?string $status): string
    {
        return self::FOLLOW_UP_STATUS_MAP[$status] ?? 'open';
    }

    /**
     * Parse the semicolon-delimited CSV file into prospect records.
     */
    private function parseCsv(string $filePath): array
    {
        $handle = fopen($filePath, 'r');
        if (!$handle) {
            throw new \RuntimeException("Could not open file: {$filePath}");
        }

        $headers = fgetcsv($handle, 0, ';');
        if ($headers === false) {
            fclose($handle);

            return [];
        }

        // Normalize headers: trim and BOM removal
        $headers = array_map(fn ($h) => trim($h), $headers);
        // Remove BOM from first header if present
        if (!empty($headers[0])) {
            $headers[0] = ltrim($headers[0], "\xEF\xBB\xBF");
        }

        $rows = [];
        while (($row = fgetcsv($handle, 0, ';')) !== false) {
            if (count($row) === 1 && trim($row[0]) === '') {
                continue; // Skip empty lines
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
}
