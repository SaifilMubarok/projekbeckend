<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\OfficeSpaceRequest;
use App\Http\Resources\Api\OfficeSpaceResource;
use App\Models\BookingTransaction;
use App\Models\OfficeSpace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OfficeSpaceController extends Controller
{
    public function index(Request $request)
    {
        $query = OfficeSpace::with(['city'])->orderBy('id');
        $officeSpaces = $request->has('per_page')
            ? $query->paginate(max(1, min(50, $request->integer('per_page', 12))))
            : $query->get();

        return OfficeSpaceResource::collection($officeSpaces);
    }

    public function show(OfficeSpace $officeSpace)
    {
        $officeSpace->load(['city', 'photos', 'benefits']);

        return new OfficeSpaceResource($officeSpace);
    }

    public function store(OfficeSpaceRequest $request): JsonResponse
    {
        $officeSpace = new OfficeSpace;
        $request->saveRecord($officeSpace, 'thumbnail');

        return $this->show($officeSpace->refresh())->response()->setStatusCode(201);
    }

    public function update(OfficeSpaceRequest $request, OfficeSpace $officeSpace): OfficeSpaceResource
    {
        $request->saveRecord($officeSpace, 'thumbnail');

        return $this->show($officeSpace->refresh());
    }

    public function destroy(OfficeSpace $officeSpace): JsonResponse
    {
        if (BookingTransaction::withTrashed()->where('office_space_id', $officeSpace->id)->exists()) {
            throw ValidationException::withMessages(['office_space' => 'Kantor memiliki riwayat booking.']);
        }

        $officeSpace->delete();

        return response()->json(['message' => 'Kantor dihapus.']);
    }
}
