<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ProviderProfile;
use App\Models\Setting;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AdminService
{
    /**
     * Dashboard aggregate stats.
     */
    public function dashboard(): array
    {
        $today = now()->toDateString();

        return [
            'orders_today'        => Order::whereDate('created_at', $today)->count(),
            'revenue_today'       => (float) Order::whereDate('created_at', $today)
                ->where('payment_status', 'paid')
                ->sum('total_amount'),
            'active_providers'    => ProviderProfile::where('is_online', true)->count(),
            'pending_withdrawals' => Withdrawal::where('status', 'pending')->count(),
            'pending_kyc'         => ProviderProfile::where('kyc_status', 'pending')->count(),
        ];
    }

    /**
     * Paginated customer list with optional search.
     */
    public function listCustomers(?string $search = null, int $page = 1): LengthAwarePaginator
    {
        return User::where('role', 'customer')
            ->when($search, fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            }))
            ->orderByDesc('created_at')
            ->paginate(20, ['*'], 'page', $page);
    }

    /**
     * Paginated provider list with optional search.
     */
    public function listProviders(?string $search = null, int $page = 1): LengthAwarePaginator
    {
        return User::where('role', 'provider')
            ->with('providerProfile')
            ->when($search, fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            }))
            ->orderByDesc('created_at')
            ->paginate(20, ['*'], 'page', $page);
    }

    /**
     * Block or unblock a user.
     */
    public function blockUser(User $user, bool $block): void
    {
        $user->update(['is_blocked' => $block]);
    }

    /**
     * Update a platform setting.
     */
    public function updateSetting(string $key, mixed $value): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => (string) $value]);
    }
}
