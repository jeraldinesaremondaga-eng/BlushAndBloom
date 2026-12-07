<?php

declare(strict_types=1);

namespace App\Controller;

use App\Locations;

final class LocationController
{
    public function __construct(private Locations $locations)
    {
    }

    public function countries(): void
    {
        json_response([
            'countries' => $this->locations->allCountries(),
        ]);
    }

    public function cities(): void
    {
        $countryInput = trim((string) ($_GET['country'] ?? ''));
        $country = $this->locations->findCountry($countryInput);
        if ($country === null) {
            json_response(['country' => null, 'cities' => [], 'valid' => false, 'canonical' => null]);
        }

        if (isset($_GET['exact'])) {
            $canonical = $this->locations->canonicalCity($country['iso'], (string) $_GET['exact']);
            json_response([
                'country' => $country['iso'],
                'valid' => $canonical !== null,
                'canonical' => $canonical,
            ]);
        }

        $query = (string) ($_GET['q'] ?? '');
        $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 60;
        json_response([
            'country' => $country['iso'],
            'cities' => $this->locations->searchCities($country['iso'], $query, $limit),
        ]);
    }
}
