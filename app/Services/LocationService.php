<?php
namespace App\Services;

use App\Models\Country;
use App\Models\Division;
use App\Models\City;
use App\Models\ZipCode;

class LocationService
{
    public function importFromJSON(string $countryName, array $data): Country
    {
        $country = Country::create([
            'label' => $countryName
        ]);

        foreach ($data as $provinceName => $cities) {
            $division = $country->divisions()->create([
                'label' => $provinceName,
            ]);

            foreach ($cities as $cityName => $zipCodes) {
                $city = $division->cities()->create([
                    'label' => $cityName
                ]);

                $zipData = collect($zipCodes)->map(fn($code) => [
                    'city_id' => $city->id,
                    'label' => (string)$code,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])->toArray();

                ZipCode::insert($zipData);
            }
        }

        return $country;
    }
}