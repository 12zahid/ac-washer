<?php

namespace App\Services;

use App\Exceptions\PricingUnavailableException;
use App\Models\PricingRule;
use App\Models\PromoCode;
use Illuminate\Support\Facades\Cache;

class PricingService
{
    /**
     * Get unit price for a given district/type/tonnage combination.
     *
     * @throws PricingUnavailableException
     */
    public function getUnitPrice(int $districtId, string $acType, string $tonnage): float
    {
        $cacheKey = "pricing:{$districtId}:{$acType}:{$tonnage}";

        $price = Cache::remember($cacheKey, 300, function () use ($districtId, $acType, $tonnage) {
            return PricingRule::where('district_id', $districtId)
                ->where('ac_type', $acType)
                ->where('tonnage', $tonnage)
                ->value('unit_price');
        });

        if ($price === null) {
            throw new PricingUnavailableException(
                "No pricing available for district {$districtId}, type {$acType}, tonnage {$tonnage}."
            );
        }

        return (float) $price;
    }

    /**
     * Calculate subtotal from a list of items.
     * Each item: ['unit_price' => float, 'quantity' => int]
     */
    public function calculateSubtotal(array $items): float
    {
        return array_reduce($items, function (float $carry, array $item) {
            return $carry + ($item['unit_price'] * $item['quantity']);
        }, 0.0);
    }

    /**
     * Apply a promo code to a subtotal.
     * Returns ['discount_amount' => float, 'promo_code_id' => int]
     *
     * @throws \InvalidArgumentException
     */
    public function applyPromoCode(float $subtotal, string $code): array
    {
        $promo = PromoCode::where('code', $code)->where('is_active', true)->first();

        if (! $promo) {
            throw new \InvalidArgumentException('Invalid or inactive promo code.');
        }

        if ($promo->expires_at->isPast()) {
            throw new \InvalidArgumentException('Promo code has expired.');
        }

        if ($promo->used_count >= $promo->max_usage) {
            throw new \InvalidArgumentException('Promo code has been fully redeemed.');
        }

        $discount = $promo->discount_type === 'flat'
            ? (float) $promo->discount_value
            : round($subtotal * ($promo->discount_value / 100), 2);

        return [
            'discount_amount' => min($discount, $subtotal),
            'promo_code_id'   => $promo->id,
        ];
    }

    /**
     * Full price calculation for an order.
     *
     * $items: [['ac_type', 'tonnage', 'quantity', 'ac_company_id'], ...]
     * Returns ['subtotal', 'discount_amount', 'total_amount', 'promo_code_id', 'line_items']
     */
    public function calculate(int $districtId, array $items, ?string $promoCode = null): array
    {
        $lineItems = [];

        foreach ($items as $item) {
            $unitPrice = $this->getUnitPrice($districtId, $item['ac_type'], $item['tonnage']);
            $lineItems[] = array_merge($item, [
                'unit_price' => $unitPrice,
                'line_total' => round($unitPrice * $item['quantity'], 2),
            ]);
        }

        $subtotal       = round($this->calculateSubtotal(array_map(fn ($i) => [
            'unit_price' => $i['unit_price'],
            'quantity'   => $i['quantity'],
        ], $lineItems)), 2);
        $discountAmount = 0.0;
        $promoCodeId    = null;

        if ($promoCode) {
            $result         = $this->applyPromoCode($subtotal, $promoCode);
            $discountAmount = $result['discount_amount'];
            $promoCodeId    = $result['promo_code_id'];
        }

        return [
            'subtotal'        => $subtotal,
            'discount_amount' => $discountAmount,
            'total_amount'    => round($subtotal - $discountAmount, 2),
            'promo_code_id'   => $promoCodeId,
            'line_items'      => $lineItems,
        ];
    }
}
