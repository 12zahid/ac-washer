<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AdminService;
use App\Services\KycService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProviderController extends Controller
{
    public function __construct(
        private readonly AdminService $adminService,
        private readonly KycService $kycService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginated = $this->adminService->listProviders($request->search);
        return response()->json([
            'data' => UserResource::collection($paginated),
            'meta' => ['current_page' => $paginated->currentPage(), 'last_page' => $paginated->lastPage(), 'total' => $paginated->total()],
        ]);
    }

    public function show(User $user): JsonResponse
    {
        abort_if($user->role !== 'provider', 404);
        return response()->json(new UserResource($user->load('providerProfile')));
    }

    public function block(Request $request, User $user): JsonResponse
    {
        abort_if($user->role !== 'provider', 404);
        $request->validate(['is_blocked' => 'required|boolean']);
        $this->adminService->blockUser($user, $request->is_blocked);
        return response()->json(['message' => $request->is_blocked ? 'Provider blocked.' : 'Provider unblocked.']);
    }

    public function updateKyc(Request $request, User $user): JsonResponse
    {
        abort_if($user->role !== 'provider', 404);
        $request->validate([
            'status' => 'required|in:verified,rejected',
            'reason' => 'required_if:status,rejected|nullable|string',
        ]);

        if ($request->status === 'verified') {
            $this->kycService->approve($user);
        } else {
            $this->kycService->reject($user, $request->reason ?? 'No reason provided.');
        }

        return response()->json(['message' => "KYC {$request->status}."]);
    }
}
