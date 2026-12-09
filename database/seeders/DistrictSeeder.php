<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\District;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DistrictSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Minimal 2 kecamatan untuk setiap kota di CitySeeder (kode Kemendagri).
        $districts = [
            '75.01' => [
                ['code' => '75.01.01', 'name' => 'Limboto'],
                ['code' => '75.01.02', 'name' => 'Telaga'],
                ['code' => '75.01.03', 'name' => 'Batudaa'],
                ['code' => '75.01.04', 'name' => 'Tibawa'],
            ],
            '75.02' => [
                ['code' => '75.02.01', 'name' => 'Paguyaman'],
                ['code' => '75.02.02', 'name' => 'Wonosari'],
            ],
            '75.03' => [
                ['code' => '75.03.01', 'name' => 'Tapa'],
                ['code' => '75.03.02', 'name' => 'Kabila'],
            ],
            '75.04' => [
                ['code' => '75.04.01', 'name' => 'Popayato'],
                ['code' => '75.04.02', 'name' => 'Lemito'],
            ],
            '75.05' => [
                ['code' => '75.05.01', 'name' => 'Atinggola'],
                ['code' => '75.05.02', 'name' => 'Kwandang'],
            ],
            '75.71' => [
                ['code' => '75.71.01', 'name' => 'Kota Barat'],
                ['code' => '75.71.02', 'name' => 'Kota Selatan'],
            ],
        ];

        foreach ($districts as $cityCode => $rows) {
            $city = City::where('code', $cityCode)->firstOrFail();

            foreach ($rows as $row) {
                District::create([
                    'city_id' => $city->id,
                    'code'    => $row['code'],
                    'name'    => $row['name'],
                ]);
            }
        }
    }
}
