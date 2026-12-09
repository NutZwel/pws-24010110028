<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Province;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CitySeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Provinsi sesuai NIM 24010110028: 28 mod 38 = 28 -> nomor 29 = Gorontalo (kode 75)
        $province = Province::where('code', 'GORONTALO')->firstOrFail();

        $cities = [
            ['code' => '75.01', 'name' => 'Kabupaten Gorontalo'],
            ['code' => '75.02', 'name' => 'Kabupaten Boalemo'],
            ['code' => '75.03', 'name' => 'Kabupaten Bone Bolango'],
            ['code' => '75.04', 'name' => 'Kabupaten Pohuwato'],
            ['code' => '75.05', 'name' => 'Kabupaten Gorontalo Utara'],
            ['code' => '75.71', 'name' => 'Kota Gorontalo'],
        ];

        foreach ($cities as $city) {
            City::create([
                'province_id' => $province->id,
                'code'        => $city['code'],
                'name'        => $city['name'],
            ]);
        }
    }
}
