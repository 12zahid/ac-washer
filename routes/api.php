<?php

use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\Auth\SocialController;
use App\Http\Controllers\Common\AcCompanyController as CommonAcCompanyController;
use App\Http\Controllers\Common\LocationController;
use App\Http\Controllers\Common\NotificationController;
use App\Http\Controllers\Customer\AddressController;
use App\Http\Controllers\Customer\OrderController as CustomerOrderController;
use App\Http\Controllers\Customer\PricingController;
use App\Http\Controllers\Customer\ProfileController as CustomerProfileController;
use App\Http\Controllers\Customer\ReviewController;
use App\Http\Controllers\Provider\KycController;
use App\Http\Controllers\Provider\OrderController as ProviderOrderController;
use App\Http\Controllers\Provider\OrderRequestController;
use App\Http\Controllers\Provider\ProfileController as ProviderProfileController;
use App\Http\Controllers\Provider\ServiceDistrictController;
use App\Http\Controllers\Provider\StatusController;
use App\Http\Controllers\Provider\WalletController;
use App\Http\Controllers\Admin\AcCompanyController as AdminAcCompanyController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PricingRuleController;
use App\Http\Controllers\Admin\PromoCodeController;
use App\Http\Controllers\Admin\ProviderController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\WithdrawalController;
use App\Http\Controllers\Webhook\RazorpayController;
use Illuminate\Support\Facades\Route;

// ─── Auth (public) ───────────────────────────────────────────────────────────
Route::prefix('auth')->group(function () {
    Route::post('otp/send',   [OtpController::class, 'send']);
    Route::post('otp/verify', [OtpController::class, 'verify']);
    Route::post('social',     [SocialController::class, 'login']);
    Route::post('logout',     LogoutController::class)->middleware('auth:sanctum');
});

// ─── Webhooks (public, signature-verified internally) ────────────────────────
Route::prefix('webhooks')->group(function () {
    Route::post('razorpay', [RazorpayController::class, 'handle']);
});

// ─── Common (any authenticated role) ─────────────────────────────────────────
Route::middleware('auth:sanctum')->prefix('common')->group(function () {
    Route::get('notifications',              [NotificationController::class, 'index']);
    Route::patch('notifications/{notification}/read', [NotificationController::class, 'markRead']);
    Route::get('states',                     [LocationController::class, 'states']);
    Route::get('districts',                  [LocationController::class, 'districts']);
    Route::post('districts/detect',          [LocationController::class, 'detect']);
    Route::get('ac-companies',               [CommonAcCompanyController::class, 'index']);
});

// ─── Customer ─────────────────────────────────────────────────────────────────
Route::middleware(['auth:sanctum', 'role:customer', 'customer.active'])->prefix('customer')->group(function () {
    Route::get('profile',  [CustomerProfileController::class, 'show']);
    Route::patch('profile', [CustomerProfileController::class, 'update']);

    Route::get('addresses',          [AddressController::class, 'index']);
    Route::post('addresses',         [AddressController::class, 'store']);
    Route::patch('addresses/{address}', [AddressController::class, 'update']);
    Route::delete('addresses/{address}', [AddressController::class, 'destroy']);

    Route::post('pricing/calculate', [PricingController::class, 'calculate']);

    Route::get('orders',                          [CustomerOrderController::class, 'index']);
    Route::post('orders',                         [CustomerOrderController::class, 'store']);
    Route::get('orders/{order}',                  [CustomerOrderController::class, 'show']);
    Route::delete('orders/{order}',               [CustomerOrderController::class, 'destroy']);
    Route::post('orders/{order}/items',           [CustomerOrderController::class, 'addItems']);
    Route::post('orders/{order}/reviews',         [ReviewController::class, 'store']);
});

// ─── Provider (profile/kyc don't require verified) ───────────────────────────
Route::middleware(['auth:sanctum', 'role:provider'])->prefix('provider')->group(function () {
    Route::get('profile',  [ProviderProfileController::class, 'show']);
    Route::patch('profile', [ProviderProfileController::class, 'update']);
    Route::post('kyc',     [KycController::class, 'store']);
    Route::patch('status', [StatusController::class, 'update']);

    Route::get('service-districts',  [ServiceDistrictController::class, 'index']);
    Route::post('service-districts', [ServiceDistrictController::class, 'store']);

    // Order routes require verified KYC
    Route::middleware('provider.verified')->group(function () {
        Route::get('order-requests',                            [OrderRequestController::class, 'index']);
        Route::get('orders',                                    [ProviderOrderController::class, 'index']);
        Route::get('orders/available',                          [ProviderOrderController::class, 'available']);
        Route::get('orders/{order}',                            [ProviderOrderController::class, 'show']);
        Route::patch('orders/{order}/status',                   [ProviderOrderController::class, 'updateStatus']);
        Route::post('orders/{order}/arrival-otp/verify',        [ProviderOrderController::class, 'verifyArrivalOtp']);
    });

    Route::get('wallet',              [WalletController::class, 'show']);
    Route::get('wallet/transactions', [WalletController::class, 'transactions']);
    Route::post('withdrawals',        [WalletController::class, 'requestWithdrawal']);
    Route::get('withdrawals',         [WalletController::class, 'listWithdrawals']);
});

// ─── Admin ────────────────────────────────────────────────────────────────────
Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('dashboard', DashboardController::class);

    Route::get('customers',              [CustomerController::class, 'index']);
    Route::get('customers/{user}',       [CustomerController::class, 'show']);
    Route::patch('customers/{user}/block', [CustomerController::class, 'block']);

    Route::get('providers',              [ProviderController::class, 'index']);
    Route::get('providers/{user}',       [ProviderController::class, 'show']);
    Route::patch('providers/{user}/block', [ProviderController::class, 'block']);
    Route::patch('providers/{user}/kyc',   [ProviderController::class, 'updateKyc']);

    Route::get('orders',         [AdminOrderController::class, 'index']);
    Route::get('orders/{order}', [AdminOrderController::class, 'show']);
    Route::patch('orders/{order}/cod/collect', [AdminOrderController::class, 'collectCod']);

    Route::get('withdrawals',                    [WithdrawalController::class, 'index']);
    Route::patch('withdrawals/{withdrawal}',     [WithdrawalController::class, 'process']);

    Route::get('pricing-rules',              [PricingRuleController::class, 'index']);
    Route::post('pricing-rules',             [PricingRuleController::class, 'store']);
    Route::patch('pricing-rules/{pricingRule}', [PricingRuleController::class, 'update']);
    Route::delete('pricing-rules/{pricingRule}', [PricingRuleController::class, 'destroy']);

    Route::get('promo-codes',              [PromoCodeController::class, 'index']);
    Route::post('promo-codes',             [PromoCodeController::class, 'store']);
    Route::delete('promo-codes/{promoCode}', [PromoCodeController::class, 'destroy']);

    Route::get('ac-companies',              [AdminAcCompanyController::class, 'index']);
    Route::post('ac-companies',             [AdminAcCompanyController::class, 'store']);
    Route::delete('ac-companies/{acCompany}', [AdminAcCompanyController::class, 'destroy']);

    Route::get('settings',   [SettingController::class, 'index']);
    Route::patch('settings', [SettingController::class, 'update']);
});
