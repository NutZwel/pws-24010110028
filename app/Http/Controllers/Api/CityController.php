<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CityResource;
use App\Models\City;
use App\Models\Province;
use Illuminate\Http\Request;

class CityController extends Controller
{
    public function index()
    {
        return CityResource::collection(City::orderBy('code')->paginate(10));
    }

    public function provinceCities(Province $province)
    {
        return CityResource::collection(
            $province->cities()->orderBy('code')->paginate(10)
        );
    }

    public function store(Request $request)
    {
        $city = City::create($request->all());

        return new CityResource($city);
    }

    public function show(City $city)
    {
        $city->load('province');

        return new CityResource($city);
    }

    public function update(Request $request, City $city)
    {
        $city->update($request->all());

        return new CityResource($city);
    }

    public function destroy(City $city)
    {
        $city->delete();

        return response()->noContent();
    }
}