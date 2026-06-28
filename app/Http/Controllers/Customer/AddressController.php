<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\CustomerAddressResource;
use App\Models\CustomerAddress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AddressController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(CustomerAddressResource::collection(
            $request->user()->customerAddresses()->with('district')->get()
        ));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'label'        => 'required|string|max:100',
            'address_text' => 'required|string',
            'latitude'     => 'required|numeric|between:-90,90',
            'longitude'    => 'required|numeric|between:-180,180',
            'district_id'  => 'required|exists:districts,id',
        ]);

        $address = $request->user()->customerAddresses()->create($data);

        return response()->json(new CustomerAddressResource($address), 201);
    }

    public function update(Request $request, CustomerAddress $address): JsonResponse
    {
        abort_if($address->user_id !== $request->user()->id, 403);

        $data = $request->validate([
            'label'        => 'sometimes|string|max:100',
            'address_text' => 'sometimes|string',
            'latitude'     => 'sometimes|numeric|between:-90,90',
            'longitude'    => 'sometimes|numeric|between:-180,180',
            'district_id'  => 'sometimes|exists:districts,id',
        ]);

        $address->update($data);

        return response()->json(new CustomerAddressResource($address->fresh()));
    }

    public function destroy(Request $request, CustomerAddress $address): JsonResponse
    {
        abort_if($address->user_id !== $request->user()->id, 403);
        $address->delete();
        return response()->json(['message' => 'Address deleted.']);
    }
}
