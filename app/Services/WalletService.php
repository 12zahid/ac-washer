<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ProviderWallet;
use App\Models\Setting;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Models\Withdrawal;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class WalletService
{
    public function __construct(
        private readonly NotificationService $notificationService
    ) {}

    /**
     * Credit a provider's wallet after order completion.
     */
    public function credit(User $provider, Order $order, float $amount): WalletTransaction
    {
        return DB::transaction(function () use ($provider, $order, $amount) {
            $wallet = ProviderWallet::firstOrCreate(
                ['provider_id' => $provider->id],
                ['balance' => 0]
            );

            $newBalance = $wallet->balance + $amount;
            $wallet->update(['balance' => $newBalance]);

            return WalletTransaction::create([
                'wallet_id'      => $wallet->id,
                'type'           => 'credit',
                'amount'         => $amount,
                'balance_after'  => $newBalance,
                'reference_type' => 'order',
                'reference_id'   => $order->id,
                'description'    => "Earnings for order #{$order->id}",
            ]);
        });
    }

    /**
     * Debit a wallet (used for approved withdrawals).
     *
     * @throws \InvalidArgumentException
     */
    public function debit(ProviderWallet $wallet, float $amount, string $referenceType, int $referenceId): WalletTransaction
    {
        return DB::transaction(function () use ($wallet, $amount, $referenceType, $referenceId) {
            $wallet->refresh(); // fresh balance

            if ($wallet->balance < $amount) {
                throw new \InvalidArgumentException('Insufficient wallet balance.');
            }

            $newBalance = $wallet->balance - $amount;
            $wallet->update(['balance' => $newBalance]);

            return WalletTransaction::create([
                'wallet_id'      => $wallet->id,
                'type'           => 'debit',
                'amount'         => $amount,
                'balance_after'  => $newBalance,
                'reference_type' => $referenceType,
                'reference_id'   => $referenceId,
            ]);
        });
    }

    /**
     * Create a withdrawal request.
     *
     * @throws \InvalidArgumentException
     */
    public function requestWithdrawal(User $provider, array $data): Withdrawal
    {
        $minAmount = (float) Setting::where('key', 'min_withdrawal_amount')->value('value');
        $wallet    = ProviderWallet::where('provider_id', $provider->id)->firstOrFail();

        if ($data['amount'] < $minAmount) {
            throw new \InvalidArgumentException("Minimum withdrawal amount is ₹{$minAmount}.");
        }

        if ($data['amount'] > $wallet->balance) {
            throw new \InvalidArgumentException('Insufficient wallet balance.');
        }

        return Withdrawal::create([
            'provider_id'          => $provider->id,
            'amount'               => $data['amount'],
            'status'               => 'pending',
            'bank_account_name'    => $data['bank_account_name'],
            'bank_account_number'  => $data['bank_account_number'],
            'bank_ifsc'            => $data['bank_ifsc'],
        ]);
    }

    /**
     * Admin approves a withdrawal.
     */
    public function approveWithdrawal(Withdrawal $withdrawal): void
    {
        DB::transaction(function () use ($withdrawal) {
            $wallet = ProviderWallet::where('provider_id', $withdrawal->provider_id)->firstOrFail();

            $this->debit($wallet, $withdrawal->amount, 'withdrawal', $withdrawal->id);

            $withdrawal->update([
                'status'       => 'approved',
                'processed_at' => now(),
            ]);

            $provider = User::find($withdrawal->provider_id);
            $this->notificationService->send(
                $provider,
                'withdrawal.approved',
                'Withdrawal Approved',
                "Your withdrawal of ₹{$withdrawal->amount} has been approved.",
                ['withdrawal_id' => $withdrawal->id]
            );
        });
    }

    /**
     * Admin rejects a withdrawal.
     */
    public function rejectWithdrawal(Withdrawal $withdrawal, ?string $note = null): void
    {
        $withdrawal->update([
            'status'       => 'rejected',
            'admin_note'   => $note,
            'processed_at' => now(),
        ]);

        $provider = User::find($withdrawal->provider_id);
        $this->notificationService->send(
            $provider,
            'withdrawal.rejected',
            'Withdrawal Rejected',
            "Your withdrawal request of ₹{$withdrawal->amount} was rejected." . ($note ? " Reason: {$note}" : ''),
            ['withdrawal_id' => $withdrawal->id]
        );
    }

    /**
     * Paginated transaction history for a provider.
     */
    public function transactions(User $provider, int $page = 1): LengthAwarePaginator
    {
        $wallet = ProviderWallet::where('provider_id', $provider->id)->first();

        if (! $wallet) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20);
        }

        return WalletTransaction::where('wallet_id', $wallet->id)
            ->orderByDesc('created_at')
            ->paginate(20, ['*'], 'page', $page);
    }
}
