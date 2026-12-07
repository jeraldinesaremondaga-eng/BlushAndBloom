<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\LocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function __construct(private LocationService $locations)
    {
    }

    public function countries(): JsonResponse
    {
        return response()->json([
            'countries' => $this->locations->allCountries(),
        ]);
    }

    public function cities(Request $request): JsonResponse
    {
        $countryInput = trim((string) $request->query('country', ''));
        $country = $this->locations->findCountry($countryInput);
        if ($country === null) {
            return response()->json([
                'country' => null,
                'cities' => [],
                'valid' => false,
                'canonical' => null,
            ]);
        }

        if ($request->query->has('exact')) {
            $canonical = $this->locations->canonicalCity($country['iso'], (string) $request->query('exact', ''));

            return response()->json([
                'country' => $country['iso'],
                'valid' => $canonical !== null,
                'canonical' => $canonical,
            ]);
        }

        $query = (string) $request->query('q', '');
        $limit = $request->query->has('limit') ? (int) $request->query('limit') : 60;

        return response()->json([
            'country' => $country['iso'],
            'cities' => $this->locations->searchCities($country['iso'], $query, $limit),
        ]);
    }
}
