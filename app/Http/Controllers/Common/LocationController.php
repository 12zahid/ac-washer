<?php

namespace App\Http\Controllers\Common;

use App\Http\Controllers\Controller;
use App\Http\Resources\DistrictResource;
use App\Http\Resources\StateResource;
use App\Models\District;
use App\Models\State;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function states(): JsonResponse
    {
        return response()->json(StateResource::collection(State::orderBy('name')->get()));
    }

    public function districts(Request $request): JsonResponse
    {
        $request->validate(['state_id' => 'required|exists:states,id']);
        $districts = District::where('state_id', $request->state_id)->orderBy('name')->get();
        return response()->json(DistrictResource::collection($districts));
    }

    public function detect(Request $request): JsonResponse
    {
        $request->validate([
            'latitude'  => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        // Simple point-in-polygon check using stored GeoJSON boundary
        $lat = $request->latitude;
        $lng = $request->longitude;

        $district = District::whereNotNull('boundary')->get()->first(function ($d) use ($lat, $lng) {
            $boundary = $d->boundary;
            if (! $boundary) return false;
            $coords = $boundary['coordinates'][0] ?? [];
            return $this->pointInPolygon($lat, $lng, $coords);
        });

        if (! $district) {
            return response()->json(['message' => 'No district found for these coordinates.'], 404);
        }

        return response()->json(new DistrictResource($district));
    }

    private function pointInPolygon(float $lat, float $lng, array $polygon): bool
    {
        $inside = false;
        $n = count($polygon);
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            $xi = $polygon[$i][0]; $yi = $polygon[$i][1];
            $xj = $polygon[$j][0]; $yj = $polygon[$j][1];
            if ((($yi > $lat) !== ($yj > $lat)) &&
                ($lng < ($xj - $xi) * ($lat - $yi) / ($yj - $yi) + $xi)) {
                $inside = !$inside;
            }
        }
        return $inside;
    }
}
