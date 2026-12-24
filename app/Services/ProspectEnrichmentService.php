<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class ProspectEnrichmentService
{
    /**
     * Search for a place using Google Places API (New) - Text Search.
     *
     * @param string $query Business name
     * @param string|null $city City to narrow the search
     * @return array|null Place details or null if not found / no API key
     */
    public function searchPlace(string $query, ?string $city = null): ?array
    {
        $apiKey = config('services.google_places.key');

        if (empty($apiKey)) {
            return null;
        }

        $searchQuery = $city ? "{$query} {$city}" : $query;

        $response = Http::withHeaders([
            'X-Goog-Api-Key' => $apiKey,
            'X-Goog-FieldMask' => 'places.id,places.displayName,places.formattedAddress,places.rating,places.userRatingCount,places.types,places.location,places.internationalPhoneNumber,places.nationalPhoneNumber,places.websiteUri,places.priceLevel,places.currentOpeningHours',
        ])->post('https://places.googleapis.com/v1/places:searchText', [
            'textQuery' => $searchQuery,
            'languageCode' => 'nl',
            'regionCode' => 'BE',
        ]);

        if (!$response->successful()) {
            return null;
        }

        $data = $response->json();

        if (empty($data['places'])) {
            return null;
        }

        $place = $data['places'][0];
        $placeId = $place['id'] ?? null;

        if (!$placeId) {
            return $this->normalizePlaceData($place);
        }

        // Fetch detailed place information
        $details = $this->getPlaceDetails($placeId);

        return array_merge($this->normalizePlaceData($place), $details);
    }

    /**
     * Get detailed place information by place ID using Places API (New).
     */
    private function getPlaceDetails(string $placeId): array
    {
        $apiKey = config('services.google_places.key');

        $response = Http::withHeaders([
            'X-Goog-Api-Key' => $apiKey,
            'X-Goog-FieldMask' => 'id,displayName,formattedAddress,nationalPhoneNumber,internationalPhoneNumber,websiteUri,rating,userRatingCount,types,priceLevel,location,currentOpeningHours',
        ])->get("https://places.googleapis.com/v1/places/{$placeId}", [
            'languageCode' => 'nl',
        ]);

        if (!$response->successful()) {
            return [];
        }

        $result = $response->json();

        if (empty($result)) {
            return [];
        }

        return [
            'google_place_id' => $result['id'] ?? null,
            'google_formatted_address' => $result['formattedAddress'] ?? null,
            'google_phone' => $result['nationalPhoneNumber'] ?? null,
            'google_international_phone' => $result['internationalPhoneNumber'] ?? null,
            'google_website' => $result['websiteUri'] ?? null,
            'google_rating' => $result['rating'] ?? null,
            'google_user_ratings_total' => $result['userRatingCount'] ?? null,
            'google_types' => $result['types'] ?? [],
            'google_price_level' => $result['priceLevel'] ?? null,
            'google_location' => $result['location'] ?? null,
            'google_opening_hours' => $result['currentOpeningHours'] ?? null,
        ];
    }

    /**
     * Normalize basic place data from text search result.
     */
    private function normalizePlaceData(array $place): array
    {
        return [
            'google_name' => $place['displayName']['text'] ?? null,
            'google_formatted_address' => $place['formattedAddress'] ?? null,
            'google_rating' => $place['rating'] ?? null,
            'google_user_ratings_total' => $place['userRatingCount'] ?? null,
            'google_types' => $place['types'] ?? [],
            'google_location' => $place['location'] ?? null,
        ];
    }

    /**
     * Check if Google Places API is configured.
     */
    public function isConfigured(): bool
    {
        return !empty(config('services.google_places.key'));
    }

    /**
     * Map Google Places types to our prospect type column key.
     *
     * @param array $googleTypes Array of Google Places type strings
     * @return string|null The mapped prospect type key, or null if no match
     */
    public function mapGooglePlaceTypeToProspectType(array $googleTypes): ?string
    {
        $typeMapping = [
            // Restaurants & cafes
            'restaurant' => 'restaurant_brasserie',
            'cafe' => 'bar_cafe',
            'coffee_shop' => 'bar_cafe',
            'bar' => 'bar_cafe',
            'pub' => 'bar_cafe',
            'bakery' => 'bar_cafe',

            // Hotels
            'hotel' => 'hotel',
            'lodging' => 'hotel',
            'resort' => 'hotel',

            // Event venues
            'night_club' => 'event_location',
            'event_venue' => 'event_location',
            'tourist_attraction' => 'event_location',

            // Food stores
            'liquor_store' => 'drinks_trade',
            'grocery_or_supermarket' => 'groothandel',
            'supermarket' => 'groothandel',
            'convenience_store' => 'groothandel',

            // Government
            'government' => 'government',
            'city_hall' => 'government',

            // Catering
            'catering' => 'caterer_traiteur',
            'food' => 'caterer_traiteur',
        ];

        foreach ($googleTypes as $googleType) {
            if (isset($typeMapping[$googleType])) {
                return $typeMapping[$googleType];
            }
        }

        return null;
    }
}
