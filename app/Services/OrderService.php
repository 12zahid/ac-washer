<?php

namespace App\Services;

use App\Exceptions\InvalidTransitionException;
use App\Jobs\MatchProvidersJob;
use App\Models\AcCompany;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PromoCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderService
{
    // Valid forward transitions
    private const TRANSITIONS = [
        'pending'     => ['accepted', 'cancelled'],
        'accepted'    => ['on_the_way', 'cancelled'],
        'on_the_way'  => ['arrived'],
        'arrived'     => ['in_progress'],
        'in_progress' => ['completed'],
    ];

    public function __construct(
        private readonly PricingService $pricingService
    ) {}

    /**
     * Create a new order.
     */
    public function create(User $customer, array $data): Order
    {
        // Validate AC companies
        $companyIds = array_column($data['items'], 'ac_company_id');
        $validCount = AcCompany::whereIn('id', $companyIds)->where('is_active', true)->count();
        if ($validCount !== count(array_unique($companyIds))) {
            throw new \InvalidArgumentException('One or more AC companies are invalid or inactive.');
        }

        $pricing = $this->pricingService->calculate(
            $data['district_id'],
            $data['items'],
            $data['promo_code'] ?? null
        );

        // Snapshot the address
        $addressSnapshot = [];
        if (! empty($data['address_id'])) {
            $address         = CustomerAddress::findOrFail($data['address_id']);
            $addressSnapshot = $address->toArray();
        }

        return DB::transaction(function () use ($customer, $data, $pricing, $addressSnapshot) {
            $order = Order::create([
                'customer_id'      => $customer->id,
                'district_id'      => $data['district_id'],
                'address_id'       => $data['address_id'] ?? null,
                'address_snapshot' => $addressSnapshot,
                'status'           => 'pending',
                'payment_method'   => $data['payment_method'],
                'payment_status'   => 'pending',
                'promo_code_id'    => $pricing['promo_code_id'],
                'subtotal'         => $pricing['subtotal'],
                'discount_amount'  => $pricing['discount_amount'],
                'total_amount'     => $pricing['total_amount'],
                'scheduled_at'     => $data['scheduled_at'],
                'notes'            => $data['notes'] ?? null,
            ]);

            foreach ($pricing['line_items'] as $item) {
                OrderItem::create([
                    'order_id'       => $order->id,
                    'ac_company_id'  => $item['ac_company_id'],
                    'ac_type'        => $item['ac_type'],
                    'tonnage'        => $item['tonnage'],
                    'quantity'       => $item['quantity'],
                    'unit_price'     => $item['unit_price'],
                    'line_total'     => $item['line_total'],
                ]);
            }

            // Increment promo usage
            if ($pricing['promo_code_id']) {
                PromoCode::where('id', $pricing['promo_code_id'])->increment('used_count');
            }

            $order->statusHistory()->create([
                'status'     => 'pending',
                'changed_by' => $customer->id,
            ]);

            MatchProvidersJob::dispatch($order->id);

            return $order->load(['items', 'statusHistory']);
        });
    }

    /**
     * Cancel an order (customer-initiated).
     */
    public function cancel(Order $order, User $actor): Order
    {
        return $this->transition($order, 'cancelled', $actor);
    }

    /**
     * Add items to an active order (arrived or in_progress).
     */
    public function addItems(Order $order, array $items): Order
    {
        if (! in_array($order->status, ['arrived', 'in_progress'])) {
            throw new \InvalidArgumentException('Items can only be added during active service.');
        }

        $companyIds = array_column($items, 'ac_company_id');
        $validCount = AcCompany::whereIn('id', $companyIds)->where('is_active', true)->count();
        if ($validCount !== count(array_unique($companyIds))) {
            throw new \InvalidArgumentException('One or more AC companies are invalid or inactive.');
        }

        return DB::transaction(function () use ($order, $items) {
            $additionalTotal = 0.0;

            foreach ($items as $item) {
                $unitPrice = $this->pricingService->getUnitPrice(
                    $order->district_id,
                    $item['ac_type'],
                    $item['tonnage']
                );
                $lineTotal = round($unitPrice * $item['quantity'], 2);

                OrderItem::create([
                    'order_id'      => $order->id,
                    'ac_company_id' => $item['ac_company_id'],
                    'ac_type'       => $item['ac_type'],
                    'tonnage'       => $item['tonnage'],
                    'quantity'      => $item['quantity'],
                    'unit_price'    => $unitPrice,
                    'line_total'    => $lineTotal,
                ]);

                $additionalTotal += $lineTotal;
            }

            $order->increment('subtotal', $additionalTotal);
            $order->increment('total_amount', $additionalTotal);
            $order->refresh();

            return $order->load('items');
        });
    }

    /**
     * Transition an order to a new status, enforcing the state machine.
     *
     * @throws InvalidTransitionException
     */
    public function transition(Order $order, string $newStatus, User $actor): Order
    {
        $current = $order->status;

        if (in_array($current, ['completed', 'cancelled'])) {
            throw new InvalidTransitionException(
                "Order is in terminal status '{$current}' and cannot be changed."
            );
        }

        $allowed = self::TRANSITIONS[$current] ?? [];

        if (! in_array($newStatus, $allowed)) {
            throw new InvalidTransitionException(
                "Cannot transition order from '{$current}' to '{$newStatus}'."
            );
        }

        $order->update(['status' => $newStatus]);

        $order->statusHistory()->create([
            'status'     => $newStatus,
            'changed_by' => $actor->id,
        ]);

        return $order->refresh();
    }
}
