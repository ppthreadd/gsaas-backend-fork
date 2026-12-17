<?php

namespace App\Http\Controllers;

use App\Models\Country;
use App\Models\Division;
use App\Models\City;
use App\Models\ZipCode;
use App\Services\LocationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class LocationController extends Controller
{
    protected LocationService $locationService;

    public function __construct(LocationService $locationService)
    {
        $this->locationService = $locationService;
    }

    /**
     * Import a full country structure from a JSON file.
     * POST /api/locations/import
     */
    public function import(Request $request): JsonResponse
    {
        $request->validate([
            'country_name' => 'required|string|unique:countries,label',
            'location_data' => 'required|file|mimes:json',
        ]);

        $file = $request->file('location_data');
        $data = json_decode(file_get_contents($file->getRealPath()), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return response()->json(['message' => 'Invalid JSON file structure.'], 422);
        }

        $country = $this->locationService->importFromJSON($request->country_name, $data);

        return response()->json([
            'message' => "Successfully imported {$country->label}.",
            'data' => $country
        ], 201);
    }

    /**
     * Get all countries for the first dropdown.
     */
    public function countries(): JsonResponse
    {
        return response()->json(
            Country::orderByRaw("CASE WHEN label = 'Philippines' THEN 0 ELSE 1 END, label")->get(['id', 'label'])
        );
    }

    /**
     * Get divisions (provinces) for a specific country.
     */
    public function divisions(Country $country): JsonResponse
    {
        return response()->json(
            $country->divisions()->orderBy('label')->get(['id', 'label'])
        );
    }

    /**
     * Get cities for a specific division.
     */
    public function cities(Division $division): JsonResponse
    {
        return response()->json(
            $division->cities()->orderBy('label')->get(['id', 'label'])
        );
    }

    /**
     * Get zip codes for a specific city.
     */
    public function zipCodes(City $city): JsonResponse
    {
        return response()->json(
            $city->zipCodes()->orderBy('label')->get(['id', 'label'])
        );
    }
}