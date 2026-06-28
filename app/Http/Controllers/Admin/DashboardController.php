<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __construct(private readonly AdminService $adminService) {}

    public function __invoke(): JsonResponse
    {
        return response()->json($this->adminService->dashboard());
    }
}
