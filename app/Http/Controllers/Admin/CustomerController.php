<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AdminService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function __construct(private readonly AdminService $adminService) {}

    public function index(Request $request): JsonResponse
    {
        $paginated = $this->adminService->listCustomers($request->search);
        return response()->json([
            'data' => UserResource::collection($paginated),
            'meta' => ['current_page' => $paginated->currentPage(), 'last_page' => $paginated->lastPage(), 'total' => $paginated->total()],
        ]);
    }

    public function show(User $user): JsonResponse
    {
        abort_if($user->role !== 'customer', 404);
        return response()->json(new UserResource($user));
    }

    public function block(Request $request, User $user): JsonResponse
    {
        abort_if($user->role !== 'customer', 404);
        $request->validate(['is_blocked' => 'required|boolean']);
        $this->adminService->blockUser($user, $request->is_blocked);
        return response()->json(['message' => $request->is_blocked ? 'Customer blocked.' : 'Customer unblocked.']);
    }
}
