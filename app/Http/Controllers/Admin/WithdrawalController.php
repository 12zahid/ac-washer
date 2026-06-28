<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\WithdrawalResource;
use App\Models\Withdrawal;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WithdrawalController extends Controller
{
    public function __construct(private readonly WalletService $walletService) {}

    public function index(Request $request): JsonResponse
    {
        $withdrawals = Withdrawal::query()
            ->when($request->status ?? 'pending', fn ($q) => $q->where('status', $request->status ?? 'pending'))
            ->with('provider')
            ->orderByDesc('created_at')
            ->paginate(20);

        return response()->json([
            'data' => WithdrawalResource::collection($withdrawals),
            'meta' => ['current_page' => $withdrawals->currentPage(), 'last_page' => $withdrawals->lastPage(), 'total' => $withdrawals->total()],
        ]);
    }

    public function process(Request $request, Withdrawal $withdrawal): JsonResponse
    {
        $request->validate([
            'action' => 'required|in:approve,reject',
            'note'   => 'nullable|string',
        ]);

        try {
            if ($request->action === 'approve') {
                $this->walletService->approveWithdrawal($withdrawal);
            } else {
                $this->walletService->rejectWithdrawal($withdrawal, $request->note);
            }
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['message' => "Withdrawal {$request->action}d."]);
    }
}
