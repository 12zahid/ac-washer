<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AcCompanyResource;
use App\Models\AcCompany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AcCompanyController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(AcCompanyResource::collection(AcCompany::orderBy('name')->get()));
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate(['name' => 'required|string|max:100|unique:ac_companies,name']);
        $company = AcCompany::create(['name' => $request->name]);
        return response()->json(new AcCompanyResource($company), 201);
    }

    public function destroy(AcCompany $acCompany): JsonResponse
    {
        $acCompany->update(['is_active' => false]);
        return response()->json(['message' => 'AC company deactivated.']);
    }
}
