<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\CityResource;
use App\Models\City;
use Illuminate\Http\Request;

class CityController extends Controller
{
    //
    public function index(Request $request)
    {
        $query = City::withCount('officeSpaces')->orderBy('id');
        $cities = $request->has('per_page')
            ? $query->paginate(max(1, min(50, $request->integer('per_page', 12))))
            : $query->get();
        return CityResource::collection($cities);
    }

    public function show(City $city)
    {
        $city->load(['officeSpaces.city', 'officeSpaces.photos']);
        $city->loadCount('officeSpaces');
        return new CityResource($city);
    }
}