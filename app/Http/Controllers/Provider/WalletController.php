<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Resources\WalletResource;
use App\Http\Resources\WalletTransactionResource;
use App\Http\Resources\WithdrawalResource;
use App\Models\ProviderWallet;
use App\Models\Withdrawal;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function __construct(private readonly WalletService $walletService) {}

    public function show(Request $request): JsonResponse
    {
        $wallet = ProviderWallet::firstOrCreate(
            ['provider_id' => $request->user()->id],
            ['balance' => 0]
        );
        return response()->json(new WalletResource($wallet));
    }

    public function transactions(Request $request): JsonResponse
    {
        $paginated = $this->walletService->transactions($request->user());
        return response()->json([
            'data' => WalletTransactionResource::collection($paginated),
            'meta' => ['current_page' => $paginated->currentPage(), 'last_page' => $paginated->lastPage(), 'total' => $paginated->total()],
        ]);
    }

    public function requestWithdrawal(Request $request): JsonResponse
    {
        $request->validate([
            'amount'               => 'required|numeric|min:1',
            'bank_account_name'    => 'required|string|max:255',
            'bank_account_number'  => 'required|string|max:50',
            'bank_ifsc'            => 'required|string|max:20',
        ]);

        try {
            $withdrawal = $this->walletService->requestWithdrawal($request->user(), $request->all());
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(new WithdrawalResource($withdrawal), 201);
    }

    public function listWithdrawals(Request $request): JsonResponse
    {
        $withdrawals = Withdrawal::where('provider_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->paginate(15);

        return response()->json([
            'data' => WithdrawalResource::collection($withdrawals),
            'meta' => ['current_page' => $withdrawals->currentPage(), 'last_page' => $withdrawals->lastPage(), 'total' => $withdrawals->total()],
        ]);
    }
}
