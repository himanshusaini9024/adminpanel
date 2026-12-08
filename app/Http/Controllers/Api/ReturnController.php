<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\ReturnOrder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\ShiprocketService;
use App\Services\OrderService;
use Razorpay\Api\Api;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReturnController extends Controller
{
    /**
     * CUSTOMER: create a return or exchange request.
     */
    public function create(Request $request)
    {

        
        $customerId = Auth::guard('customer')->id();

        if (!$customerId) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'order_id'      => 'required',        // this is actually the order_number from the frontend
            'order_item_id' => 'required|exists:order_items,id',
            'reason'        => 'required|string',
            'comment'       => 'required|string',
            'type'          => 'required|in:return,exchange',
            'exchange_size' => 'required_if:type,exchange',
            'refund_account_name'   => 'nullable|string|max:120',
            'refund_bank_name'      => 'nullable|string|max:120',
            'refund_account_number' => 'nullable|string|max:40',
            'refund_ifsc'           => 'nullable|string|max:20',
            'refund_upi'            => 'nullable|string|max:80',
        ]);

        $order = Order::where('order_number', $request->order_id)
            ->where('customer_id', $customerId) 
            ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found',
            ], 404);
        }

        // Make sure the item being returned actually belongs to this order.
        $orderItem = OrderItem::where('id', $request->order_item_id)
            ->where('order_id', $order->id)
            ->first();

        if (!$orderItem) {
            return response()->json([
                'message' => 'Item does not belong to this order',
            ], 422);
        }

        // Allow only delivered orders, and only within the return window.
        if (!$order->isWithinReturnWindow()) {
            return response()->json([
                'message' => 'Return/exchange window has closed for this order',
            ], 400);
        }

        // Partial returns: allow other items on the same order to be returned later.
        // Block only if THIS line item already has an active (non-rejected) request.
        $existingForItem = ReturnOrder::where('order_id', $order->id)
            ->where('order_item_id', $orderItem->id)
            ->where('status', '!=', 'rejected')
            ->first();

        if ($existingForItem) {
            return response()->json([
                'message' => 'A return/exchange request already exists for this product',
            ], 400);
        }

        $isCodOrder = strtolower((string) $order->payment_method) === 'cod'
            || empty($order->razorpay_payment_id);
        $needsBankDetails = $isCodOrder && $request->type === 'return';

        if ($needsBankDetails) {
            $hasUpi = filled($request->refund_upi);
            $hasBank = filled($request->refund_account_name)
                && filled($request->refund_bank_name)
                && filled($request->refund_account_number)
                && filled($request->refund_ifsc);

            if (!$hasUpi && !$hasBank) {
                return response()->json([
                    'message' => 'For COD refunds, please provide UPI ID or complete bank account details.',
                ], 422);
            }

            if ($hasBank && !preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/i', (string) $request->refund_ifsc)) {
                return response()->json([
                    'message' => 'Please enter a valid IFSC code.',
                ], 422);
            }
        }

        $return = DB::transaction(function () use ($order, $orderItem, $request, $customerId, $needsBankDetails) {
            return ReturnOrder::create([
                'order_id'      => $order->id,
                'order_item_id' => $orderItem->id,
                'order_number'  => $order->order_number,
                'user_id'       => $customerId,
                'reason'        => $request->reason,
                'type'          => $request->type,
                'exchange_size' => $request->exchange_size,
                'comment'       => $request->comment,
                'status'        => 'pending',
                'refund_account_name'   => $needsBankDetails ? $request->refund_account_name : null,
                'refund_bank_name'      => $needsBankDetails ? $request->refund_bank_name : null,
                'refund_account_number' => $needsBankDetails ? $request->refund_account_number : null,
                'refund_ifsc'           => $needsBankDetails ? strtoupper((string) $request->refund_ifsc) : null,
                'refund_upi'            => $needsBankDetails ? $request->refund_upi : null,
            ]);
        });

        $return->notifyCustomer();

        return response()->json([
            'success' => true,
            'return'  => $return,
        ]);
    }

    // ============================================================
    // ADMIN
    // ============================================================

    public function adminReturns()
    {
        $returns = ReturnOrder::with('order', 'orderItem')
            ->latest()
            ->get();

        return view('backend.return.index', compact('returns'));
    }

    /**
     * ADMIN: approve a pending return/exchange and schedule reverse pickup via Shiprocket.
     */
    public function approve($id, $sku)
    {
        $return = ReturnOrder::with(['order', 'orderItem'])->findOrFail($id);

        if (!in_array($return->status, ['pending', 'pickup_failed'], true)) {
            return back()->with('error', 'Already processed');
        }

        $shiprocket = new ShiprocketService();
        try {
            $response = $shiprocket->createReturn($return, $sku);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $statusCode = (int) ($response['status_code'] ?? 0);
        $success = !empty($response['shipment_id'])
            && in_array($statusCode, [21, 22, 23, 28], true)
            && empty($response['error']);

        // createReturn also assigns AWB; treat assigned reverse pickup as success even if
        // Shiprocket still reports pending (21) after AWB.
        if ($success || (!empty($response['awb_code']) && !empty($response['shipment_id']))) {
            $previous = $return->status;
            $return->update([
                'status'              => 'pickup_scheduled',
                'reverse_order_id'    => $response['order_id'] ?? null,
                'reverse_shipment_id' => $response['shipment_id'] ?? null,
                'reverse_awb'         => $response['awb_code'] ?? null,
                'courier'             => $response['courier_name']
                    ?? $response['company_name']
                    ?? null,
            ]);
            $return->notifyCustomer($previous);

            return back()->with(
                'success',
                $response['message']
                    ?? ('Reverse pickup scheduled'
                        . (!empty($response['awb_code']) ? ' (AWB ' . $response['awb_code'] . ')' : ''))
            );
        }

        $previous = $return->status;
        $detail = $response['message']
            ?? (($response['status'] ?? 'unknown') . ' (code ' . $statusCode . ')');

        // Keep Shiprocket return ids even when AWB fails so Retry Pickup can reuse context.
        $return->update([
            'status'              => 'pickup_failed',
            'reverse_order_id'    => $response['order_id'] ?? $return->reverse_order_id,
            'reverse_shipment_id' => $response['shipment_id'] ?? $return->reverse_shipment_id,
            'refund_notes'        => 'Shiprocket pickup failed: ' . $detail,
        ]);
        $return->notifyCustomer($previous);

        return back()->with('error', 'Failed to schedule reverse pickup: ' . $detail);
    }

    /**
     * ADMIN: reject a pending return/exchange.
     */
    public function reject($id)
    {
        $return = ReturnOrder::findOrFail($id);

        if ($return->status !== 'pending') {
            return back()->with('error', 'Already processed');
        }

        $return->update(['status' => 'rejected']);
        $return->notifyCustomer('pending');

        return back()->with('success', 'Return rejected successfully');
    }

    /**
     * WEBHOOK / ADMIN: mark the reverse shipment as picked up from the customer.
     */
    public function markPickedUp($id)
    {
        $return = ReturnOrder::findOrFail($id);

        if ($return->status !== 'pickup_scheduled') {
            return back()->with('error', 'Return is not awaiting pickup');
        }

        $previous = $return->status;
        $return->update(['status' => 'picked_up']);
        $return->notifyCustomer($previous);

        return back()->with('success', 'Marked as picked up');
    }

    /**
     * WEBHOOK / ADMIN: mark the returned item as received at the warehouse.
     * This unlocks refund / exchange processing below.
     */
    public function markDelivered($id)
    {
        $return = ReturnOrder::findOrFail($id);

        if ($return->status !== 'picked_up') {
            return back()->with('error', 'Return has not been picked up yet');
        }

        $previous = $return->status;
        $return->update(['status' => 'delivered']);
        $return->notifyCustomer($previous);

        return back()->with('success', 'Marked as received at warehouse');
    }

    /**
     * ADMIN: refund only the returned line item once it is received.
     * - Online/Razorpay: partial refund of that item amount
     * - COD: mark as manually refunded (UPI/bank/store credit handled offline)
     */
    public function processRefund($id, $paymentId)
    {
        try {
            $return = ReturnOrder::with(['order', 'orderItem'])->findOrFail($id);

            if ($return->type !== 'return') {
                return back()->with('error', 'This request is an exchange, not a return.');
            }

            if ($return->status !== 'delivered') {
                return back()->with('error', 'Product not received yet');
            }

            $order = $return->order;
            $item = $return->orderItem;
            $refundAmount = round(
                (float) ($item->price ?? 0) * max(1, (int) ($item->quantity ?? 1)),
                2
            );

            if ($refundAmount <= 0) {
                return back()->with('error', 'Could not calculate refund amount for this item.');
            }

            $isCod = strtolower((string) $order->payment_method) === 'cod'
                || empty($order->razorpay_payment_id)
                || in_array((string) $paymentId, ['cod', '0', 'null', '-'], true);

            if ($isCod) {
                $bankSummary = collect([
                    $return->refund_upi ? 'UPI: ' . $return->refund_upi : null,
                    $return->refund_account_name ? 'Name: ' . $return->refund_account_name : null,
                    $return->refund_bank_name ? 'Bank: ' . $return->refund_bank_name : null,
                    $return->refund_account_number ? 'A/C: ' . $return->refund_account_number : null,
                    $return->refund_ifsc ? 'IFSC: ' . $return->refund_ifsc : null,
                ])->filter()->implode(' | ');

                if ($bankSummary === '') {
                    return back()->with(
                        'error',
                        'Customer bank/UPI details are missing. Ask the customer to share refund details before marking paid.'
                    );
                }

                $return->update([
                    'status'        => 'refunded',
                    'refund_id'     => 'COD-' . $return->id . '-' . now()->format('YmdHis'),
                    'refund_amount' => $refundAmount,
                    'refunded_at'   => now(),
                    'refund_method' => 'cod_manual',
                    'refund_notes'  => 'COD refund paid manually. ' . $bankSummary,
                ]);

                $this->maybeMarkOrderFullyRefunded($order);
                $return->notifyCustomer('delivered');

                return back()->with(
                    'success',
                    'COD refund marked for ₹' . number_format($refundAmount, 2)
                    . '. Transfer to: ' . $bankSummary
                );
            }

            $razorpayPaymentId = $order->razorpay_payment_id ?: $paymentId;
            $api = new Api(env('RAZORPAY_KEY_ID'), env('RAZORPAY_KEY_SECRET'));

            // Partial refund: only the returned product amount (paise)
            $refund = $api->payment
                ->fetch($razorpayPaymentId)
                ->refund([
                    'amount' => (int) round($refundAmount * 100),
                    'notes'  => [
                        'return_id'     => (string) $return->id,
                        'order_number'  => (string) $order->order_number,
                        'order_item_id' => (string) $return->order_item_id,
                        'reason'        => 'partial_return',
                    ],
                ]);

            $return->update([
                'status'        => 'refunded',
                'refund_id'     => $refund['id'],
                'refund_amount' => $refundAmount,
                'refunded_at'   => now(),
                'refund_method' => 'razorpay',
            ]);

            $this->maybeMarkOrderFullyRefunded($order);
            $return->notifyCustomer('delivered');

            return back()->with(
                'success',
                'Partial refund of ₹' . number_format($refundAmount, 2) . ' processed successfully'
            );
        } catch (\Exception $e) {
            Log::error('Refund Error', ['message' => $e->getMessage()]);

            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Mark parent order refunded only when every line item has a completed refund.
     */
    private function maybeMarkOrderFullyRefunded(Order $order): void
    {
        $itemIds = $order->items()->pluck('id');
        if ($itemIds->isEmpty()) {
            return;
        }

        $refundedItemIds = ReturnOrder::where('order_id', $order->id)
            ->where('status', 'refunded')
            ->whereNotNull('order_item_id')
            ->pluck('order_item_id')
            ->unique();

        if ($itemIds->diff($refundedItemIds)->isEmpty()) {
            $order->update(['status' => 'refunded']);
        }
    }

    /**
     * ADMIN: create the replacement order for an exchange once the original
     * item is received back at the warehouse. Only the exchanged line item's
     * size/color changes — every other item on the order ships unchanged.
     */
    public function processExchange($id, OrderService $orderService)
    {
        $return = ReturnOrder::with('order.items', 'orderItem')->findOrFail($id);

        if ($return->type !== 'exchange') {
            return back()->with('error', 'This is not an exchange request.');
        }

        if ($return->status !== 'delivered') {
            return back()->with('error', 'Returned product has not been received yet.');
        }

        if ($return->replacement_order_id) {
            return back()->with('error', 'Replacement order already created.');
        }

        try {
            $items = [];

            foreach ($return->order->items as $item) {
                $isExchangedItem = $item->id === $return->order_item_id;

                $items[] = [
                    'id'       => $item->product_id,
                    'sku'      => $item->sku,
                    'price'    => $item->price,
                    'quantity' => $item->quantity,
                    'thumb'    => ['url' => $item->image],
                    // Only the exchanged item's size changes; everything else
                    // carries over exactly as it was on the original order.
                    'size'     => $isExchangedItem ? $return->exchange_size : $item->size,
                    'name'     => $item->name,
                    'color'    => $isExchangedItem
                        ? ($return->exchange_color ?? $item->color)
                        : $item->color,
                ];
            }

            $data = [
                'customer_id'       => $return->order->customer_id,
                'payment_id'        => null,
                'razorpay_order_id' => null,

                'sub_total'         => $return->order->sub_total,
                'total_amount'      => $return->order->total_amount,
                'quantity'          => $return->order->quantity,

                'city'              => $return->order->city,
                'state'             => $return->order->state,
                'pincode'           => $return->order->post_code,

                'payment_method'    => $return->order->payment_method,
                'payment_status'    => 'paid', // already paid on the original order

                'first_name'        => $return->order->first_name,
                'last_name'         => $return->order->last_name,

                'phone'             => $return->order->phone,
                'email'             => $return->order->email,

                'address1'          => $return->order->address1,
                'address2'          => $return->order->address2,

                'items'             => $items,
                'order_type'        => 'exchange',
                'parent_order_id'   => $return->order->id,
                'skip_first_order_discount' => true,
            ];

            // OrderService manages its own transaction internally.
            $replacementOrder = $orderService->createOrder($data);

            $replacementOrder->update([
                'parent_order_id' => $return->order->id,
                'order_type'      => 'exchange',
            ]);

            $return->order->update(['status' => 'exchanged']);

            $return->update([
                'replacement_order_id' => $replacementOrder->id,
                'status'                => 'replacement_created',
            ]);

            $return->notifyCustomer('delivered');

            Log::info('Exchange replacement order created', [
                'return_id'            => $return->id,
                'replacement_order_id' => $replacementOrder->id,
            ]);

            return back()->with('success', 'Replacement order created successfully.');
        } catch (\Exception $e) {
            Log::error('Exchange Error', ['message' => $e->getMessage()]);

            return back()->with('error', $e->getMessage());
        }
    }
}