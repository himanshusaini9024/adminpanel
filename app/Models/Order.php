<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'customer_id',
        'order_number',
        'sub_total',
        'quantity',
        'delivery_charge',
        'cod_charge',
        'status',
        'total_amount',
        'first_name',
        'last_name',
        'country',
        'post_code',
        'address1',
        'address2',
        'phone',
        'email',
        'payment_method',
        'payment_status',
        'shipping_id',
        'coupon',
        'coupon_code',
        'city',
        'state',
        'expected_delivery_date',
        'delivered_at',          // NEW: actual delivery timestamp (source of truth for return window)
        'razorpay_order_id',
        'razorpay_payment_id',
        'order_type',
        'parent_order_id',
        'courier_remark',
        'rto_initiated_at',
        'rto_delivered_at',
        'order_source',
        'payment_reference',
        'payment_proof',
        'paid_at',
        'admin_note',
    ];

    protected $casts = [
        'expected_delivery_date' => 'date',
        'delivered_at'           => 'datetime',
        'rto_initiated_at'       => 'datetime',
        'rto_delivered_at'       => 'datetime',
        'paid_at'                => 'datetime',
        'stock_deducted_at'      => 'datetime',
        'stock_restored_at'      => 'datetime',
    ];

    public const STATUS_LABELS = [
        'new' => 'New',
        'process' => 'Processing',
        'shipped' => 'Shipped',
        'out_for_delivery' => 'Out for delivery',
        'undelivered' => 'Delivery attempt failed',
        'delivered' => 'Delivered',
        'rto' => 'Returning to warehouse (RTO)',
        'rto_delivered' => 'Returned to warehouse (RTO)',
        'lost' => 'Lost / damaged in transit',
        'cancel' => 'Cancelled',
        'exchanged' => 'Exchanged',
        'refunded' => 'Refunded',
    ];

    /**
     * How far along an order is. Courier webhooks can arrive late or out of order, so a
     * webhook may only move an order to an equal or higher rank (never e.g. delivered → shipped).
     */
    public const STATUS_RANK = [
        'new' => 0,
        'process' => 0,
        'cancel' => 1,
        'shipped' => 1,
        'out_for_delivery' => 2,
        'undelivered' => 2,
        'delivered' => 3,
        'exchanged' => 4,
        'rto' => 5,
        'lost' => 6,
        'rto_delivered' => 7,
        'refunded' => 8,
    ];

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function canMoveToStatus(string $status): bool
    {
        return (self::STATUS_RANK[$status] ?? 0) >= (self::STATUS_RANK[$this->status] ?? 0);
    }

    public const PAYMENT_METHOD_LABELS = [
        'cod' => 'Cash on Delivery',
        'online' => 'Online (Razorpay)',
        'bank_transfer' => 'Bank transfer',
        'paypal' => 'PayPal',
    ];

    public const SOURCE_LABELS = [
        'website' => 'Website',
        'whatsapp' => 'WhatsApp',
        'instagram' => 'Instagram',
        'phone' => 'Phone call',
        'store' => 'In store',
    ];

    public function getPaymentMethodLabelAttribute(): string
    {
        return self::PAYMENT_METHOD_LABELS[$this->payment_method] ?? ucfirst((string) $this->payment_method);
    }

    public function getSourceLabelAttribute(): string
    {
        return self::SOURCE_LABELS[$this->order_source ?? 'website'] ?? ucfirst((string) $this->order_source);
    }

    /** Replacement order created from an exchange request. */
    public function isExchangeReplacement(): bool
    {
        return ($this->order_type ?? 'normal') === 'exchange';
    }

    /** Bank-transfer order still waiting for the money to arrive. */
    public function isAwaitingBankPayment(): bool
    {
        return $this->payment_method === 'bank_transfer' && $this->payment_status !== 'paid';
    }

    protected $appends = ['can_update_address'];

    protected static function booted()
    {
        // Cancelling gives stock back; un-cancelling takes it again (whatever screen/webhook changed it).
        static::updated(function (Order $order) {
            if (!$order->wasChanged('status')) {
                return;
            }

            $inventory = app(\App\Services\InventoryService::class);
            $from = $order->getOriginal('status');

            if ($order->status === 'cancel' && $from !== 'cancel') {
                $inventory->restoreForOrder($order);
            } elseif ($from === 'cancel' && $order->status !== 'cancel' && $order->stock_restored_at) {
                $inventory->deductForOrder($order, false, 'order_reinstated');
            }
        });
    }

    public function getCanUpdateAddressAttribute(): bool
    {
        if (!in_array($this->status, ['new', 'process'], true)) {
            return false;
        }

        if (!$this->created_at) {
            return false;
        }

        return $this->created_at->gt(now()->subHours(24));
    }

    public function cart_info()
    {
        return $this->hasMany(Cart::class, 'order_id', 'id');
    }

    public static function getAllOrder($id)
    {
        return Order::with('cart_info')->find($id);
    }

    public static function countActiveOrder()
    {
        $data = Order::count();
        return $data ?: 0;
    }

    public function cart()
    {
        return $this->hasMany(Cart::class);
    }

    public function shipping()
    {
        return $this->belongsTo(Shipping::class, 'shipping_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Latest return (kept for older UI). Prefer returnRequests() for partial returns.
     */
    public function returnRequest()
    {
        return $this->hasOne(ReturnOrder::class, 'order_id', 'id')->latestOfMany();
    }

    /**
     * All return/exchange requests on this order (one per line item possible).
     */
    public function returnRequests()
    {
        return $this->hasMany(ReturnOrder::class, 'order_id', 'id');
    }

    public function replacementOrder()
    {
        return $this->hasOne(Order::class, 'parent_order_id');
    }

    /**
     * Order this one was created to replace (for exchange replacement orders).
     */
    public function parentOrder()
    {
        return $this->belongsTo(Order::class, 'parent_order_id');
    }

    /**
     * Whether this order is still within its return/exchange eligibility window.
     * Uses delivered_at (actual delivery) when available, falling back to the
     * estimated delivery date only if the real timestamp hasn't been recorded yet.
     */
    public function isWithinReturnWindow(int $days = 7): bool
    {
        if ($this->status !== 'delivered') {
            return false;
        }

        $deliveredDate = $this->delivered_at ?? $this->expected_delivery_date;

        if (!$deliveredDate) {
            return false;
        }

        $diffDays = now()->diffInDays($deliveredDate, false) * -1;

        return $diffDays >= 0 && $diffDays <= $days;
    }
}