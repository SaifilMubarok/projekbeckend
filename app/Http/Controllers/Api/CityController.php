<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CityRequest;
use App\Http\Resources\Api\CityResource;
use App\Models\City;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CityController extends Controller
{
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

    public function store(CityRequest $request): JsonResponse
    {
        $city = new City;
        $request->saveRecord($city, 'photo');

        return $this->show($city->refresh())->response()->setStatusCode(201);
    }

    public function update(CityRequest $request, City $city): CityResource
    {
        $request->saveRecord($city, 'photo');

        return $this->show($city->refresh());
    }

    public function destroy(City $city): JsonResponse
    {
        if ($city->officeSpaces()->exists()) {
            throw ValidationException::withMessages(['city' => 'Kota masih memiliki kantor aktif.']);
        }

        $city->delete();

        return response()->json(['message' => 'Kota dihapus.']);
    }
}
