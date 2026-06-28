<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Resources\DistrictResource;
use App\Models\District;
use App\Models\ProviderServiceDistrict;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ServiceDistrictController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $districts = District::whereIn('id',
            ProviderServiceDistrict::where('provider_id', $request->user()->id)->pluck('district_id')
        )->get();

        return response()->json(DistrictResource::collection($districts));
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'district_ids'   => 'required|array|min:1|max:5',
            'district_ids.*' => 'exists:districts,id',
        ]);

        DB::transaction(function () use ($request) {
            ProviderServiceDistrict::where('provider_id', $request->user()->id)->delete();

            foreach (array_unique($request->district_ids) as $districtId) {
                ProviderServiceDistrict::create([
                    'provider_id' => $request->user()->id,
                    'district_id' => $districtId,
                ]);
            }
        });

        return response()->json(['message' => 'Service districts updated.']);
    }
}
