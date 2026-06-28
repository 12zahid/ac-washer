<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AdminService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function __construct(private readonly AdminService $adminService) {}

    public function index(): JsonResponse
    {
        return response()->json(Setting::pluck('value', 'key'));
    }

    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'commission_rate'       => 'sometimes|numeric|min:0|max:100',
            'min_withdrawal_amount' => 'sometimes|numeric|min:0',
        ]);

        foreach ($request->only(['commission_rate', 'min_withdrawal_amount']) as $key => $value) {
            $this->adminService->updateSetting($key, $value);
        }

        return response()->json(['message' => 'Settings updated.']);
    }
}
