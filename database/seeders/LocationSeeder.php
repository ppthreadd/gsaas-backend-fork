<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\Division;
use App\Models\City;
use App\Models\ZipCode;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $json = file_get_contents(database_path('seeders/data/locations_template.json'));
        $data = json_decode($json, true);

        // Philippines WOOH
        if (isset($data['Philippines'])) {
            $ph = ['Philippines' => $data['Philippines']];
            unset($data['Philippines']);
            $data = $ph + $data;
        }

        $countryCount  = 0;
        $divisionCount = 0;
        $cityCount     = 0;
        $zipCount      = 0;

        foreach ($data as $countryName => $divisions) {
            $country = Country::updateOrCreate(['label' => $countryName]);
            $countryCount++;

            foreach ($divisions as $divisionName => $cities) {
                $division = Division::updateOrCreate(
                    ['label' => $divisionName, 'country_id' => $country->id]
                );
                $divisionCount++;

                foreach ($cities as $cityName => $zipCodes) {
                    $city = City::updateOrCreate(
                        ['label' => $cityName, 'division_id' => $division->id]
                    );
                    $cityCount++;

                    foreach ($zipCodes as $zip) {
                        ZipCode::updateOrCreate(
                            ['label' => (string)$zip, 'city_id' => $city->id]
                        );
                        $zipCount++;
                    }
                }
            }
        }

        $this->command->info("Locations seeded: {$countryCount} countries, {$divisionCount} divisions, {$cityCount} cities, {$zipCount} zip codes");
    }
}