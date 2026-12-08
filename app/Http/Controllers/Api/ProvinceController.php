<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProvinceResource;
use App\Models\Province;
use Illuminate\Http\Request;

class ProvinceController extends Controller
{
    public function index()
    {
        return ProvinceResource::collection(Province::orderBy('id')->paginate(10));
    }

    public function store(Request $request)
    {
        $province = Province::create($request->all());

        return new ProvinceResource($province);
    }

    public function show(Province $province)
    {
        return new ProvinceResource($province);
    }

    public function update(Request $request, Province $province)
    {
        $province->update($request->all());

        return new ProvinceResource($province);
    }

    public function destroy(Province $province)
    {
        $province->delete();

        return response()->noContent();
    }
}