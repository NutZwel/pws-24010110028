<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DistrictResource;
use App\Models\City;
use App\Models\District;
use Illuminate\Http\Request;

class DistrictController extends Controller
{
    public function index()
    {
        return DistrictResource::collection(District::orderBy('code')->paginate(10));
    }

    public function cityDistricts(City $city)
    {
        return DistrictResource::collection(
            $city->districts()->orderBy('code')->paginate(10)
        );
    }

    public function store(Request $request)
    {
        $district = District::create($request->all());

        return new DistrictResource($district);
    }

    public function show(District $district)
    {
        $district->load('city');

        return new DistrictResource($district);
    }

    public function update(Request $request, District $district)
    {
        $district->update($request->all());

        return new DistrictResource($district);
    }

    public function destroy(District $district)
    {
        $district->delete();

        return response()->noContent();
    }
}