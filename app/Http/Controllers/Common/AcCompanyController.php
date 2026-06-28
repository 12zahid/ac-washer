<?php

namespace App\Http\Controllers\Common;

use App\Http\Controllers\Controller;
use App\Http\Resources\AcCompanyResource;
use App\Models\AcCompany;
use Illuminate\Http\JsonResponse;

class AcCompanyController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(AcCompanyResource::collection(
            AcCompany::where('is_active', true)->orderBy('name')->get()
        ));
    }
}
