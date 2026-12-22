<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\OrderItem;
use App\Models\Order;
use App\Services\ShiprocketService;
use App\Services\OrderService;
use App\Services\PaidOrderService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Jobs\OrderPlacedJob;
use App\Jobs\MetaPurchaseJob;
use Illuminate\Support\Arr;
use App\Jobs\OrderStatusNotificationJob;

class OrderController extends Controller
{
    /**
     * Customer's own order list. Scoped to the authenticated customer only —
     * never trust a customer_id passed in from the client for this.
     */
    public function index(Request $request)
    {
        $customerId = Auth::guard('customer')->id();

        if (!$customerId) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $orders = Order::with([
                'items',
                'returnRequest',
                'returnRequest.orderItem',
                'returnRequest.replacementOrder.items',
                'returnRequests',
                'returnRequests.orderItem',
                'returnRequests.replacementOrder.items',
                'parentOrder:id,order_number',
            ])
            ->where('customer_id', $customerId)
            ->latest()
            ->get();

        return response()->json($orders);
    }

    public function store(Request $request, OrderService $orderService, PaidOrderService $paidOrders)
    {
        try {
            $created = true;

            if ($request->input('payment_status') === 'paid') {
                $razorpayOrderId = (string) $request->input('razorpay_order_id');
                $paymentId = $request->input('payment_id');

                if (
                    $razorpayOrderId === '' ||
                    !$paidOrders->isPaid(
                        $razorpayOrderId,
                        $paymentId,
                        $request->input('razorpay_signature')
                    )
                ) {
                    Log::warning('Paid order rejected: payment not confirmed by Razorpay', [
                        'razorpay_order_id' => $razorpayOrderId ?: null,
                        'payment_id' => $paymentId,
                    ]);

                    return response()->json([
                        'success' => false,
                        'message' => 'We could not confirm your payment yet. If money was deducted, your order will be confirmed automatically within a few minutes.',
                    ], 422);
                }

                [$order, $created] = $paidOrders->complete(
                    $razorpayOrderId,
                    $paymentId,
                    Arr::except($request->all(), ['razorpay_signature', 'meta']),
                    'browser'
                );
            } else {
                $order = $orderService->createOrder(Arr::except($request->all(), ['meta']));
            }

            if ($created) {
                OrderPlacedJob::dispatch($order->id);

                // Runs after the response is sent, so Meta's API never slows down checkout.
                MetaPurchaseJob::dispatchAfterResponse($order->id, [
                    'ip' => $request->header('CF-Connecting-IP') ?: $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'fbp' => $request->input('meta.fbp'),
                    'fbc' => $request->input('meta.fbc'),
                    'event_source_url' => $request->input('meta.event_source_url'),
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Order created successfully',
                'order'   => $order,
            ]);
        } catch (\InvalidArgumentException $e) {
            $this->flagPaidFailure($request, $paidOrders, $e);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Order controller Error', [
                'message' => $e->getMessage(),
                'line'    => $e->getLine(),
                'file'    => $e->getFile(),
            ]);
            $this->flagPaidFailure($request, $paidOrders, $e);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    private function flagPaidFailure(Request $request, PaidOrderService $paidOrders, \Exception $e): void
    {
        if ($request->input('payment_status') === 'paid' && $request->filled('razorpay_order_id')) {
            $paidOrders->markFailed((string) $request->input('razorpay_order_id'), $e->getMessage());
        }
    }

    public function latest(Request $request)
    {
        $customerId = Auth::guard('customer')->id()
            ?? $request->query('customer_id');

        if (!$customerId) {
            return response()->json(['message' => 'Customer required'], 400);
        }

        $order = Order::with('items')
            ->where('customer_id', $customerId)
            ->latest()
            ->first();

        if (!$order) {
            return response()->json(['message' => 'No order found'], 404);
        }

        return response()->json(['order' => $order]);
    }

    /**
     * Called by your Shiprocket webhook (or an admin action) when the forward
     * shipment is actually delivered. This is what the 7-day return window
     * should be measured from — not the estimated delivery date.
     */

    /**
     * Public order tracking by order number or AWB / tracking ID.
     * Returns a limited order payload suitable for the track-order UI.
     */
    public function track(Request $request)
    {
        $data = $request->validate([
            'query' => 'required|string|max:100',
        ]);

        $query = trim($data['query']);
        $normalized = ltrim($query, '#');

        $order = Order::with('items')
            ->where(function ($q) use ($normalized) {
                $q->where('order_number', $normalized)
                  ->orWhere('awb_code', $normalized);
            })
            ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'No order found for this order ID.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status,
                'status_label' => $order->status_label,
                'courier_remark' => $order->courier_remark,
                'rto_initiated_at' => $order->rto_initiated_at,
                'rto_delivered_at' => $order->rto_delivered_at,
                'payment_method' => $order->payment_method,
                'payment_status' => $order->payment_status,
                'sub_total' => $order->sub_total,
                'coupon' => (float) ($order->coupon ?? 0),
                'cod_charge' => (float) ($order->cod_charge ?? 0),
                'total_amount' => $order->total_amount,
                'first_name' => $order->first_name,
                'last_name' => $order->last_name,
                'phone' => $order->phone,
                'address1' => $order->address1,
                'address2' => $order->address2,
                'city' => $order->city,
                'state' => $order->state,
                'country' => $order->country,
                'post_code' => $order->post_code,
                'awb_code' => $order->awb_code,
                'courier_name' => $order->courier_name,
                'created_at' => $order->created_at,
                'expected_delivery_date' => $order->expected_delivery_date,
                'delivered_at' => $order->delivered_at,
                'can_update_address' => $order->can_update_address,
                'items' => $order->items->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'product_id' => $item->product_id,
                        'name' => $item->name,
                        'sku' => $item->sku,
                        'size' => $item->size,
                        'color' => $item->color,
                        'quantity' => $item->quantity,
                        'price' => $item->price,
                        'image' => $item->image,
                    ];
                })->values(),
            ],
        ]);
    }


    /**
     * Customer may update delivery address within 24 hours of placing the order,
     * and only while the order is still new/processing (not yet shipped).
     */
    public function updateAddress(Request $request, $orderNumber)
    {
        $customerId = Auth::guard('customer')->id();

        if (!$customerId) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $order = Order::with('items')
            ->where('order_number', ltrim((string) $orderNumber, '#'))
            ->where('customer_id', $customerId)
            ->first();

        if (!$order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        if (!$order->can_update_address) {
            return response()->json([
                'success' => false,
                'message' => 'Address can only be updated within 24 hours of order placement, and before the order is shipped.',
            ], 422);
        }

        $data = $request->validate([
            'first_name' => 'required|string|max:120',
            'phone'      => 'required|string|max:20',
            'address1'   => 'required|string|max:255',
            'address2'   => 'nullable|string|max:255',
            'city'       => 'required|string|max:120',
            'state'      => 'required|string|max:120',
            'post_code'  => 'required|string|max:20',
            'country'    => 'nullable|string|max:60',
        ]);

        $order->update([
            'first_name' => $data['first_name'],
            'last_name'  => $data['first_name'],
            'phone'      => $data['phone'],
            'address1'   => $data['address1'],
            'address2'   => $data['address2'] ?? null,
            'city'       => $data['city'],
            'state'      => $data['state'],
            'post_code'  => $data['post_code'],
            'country'    => $data['country'] ?? ($order->country ?: 'IND'),
        ]);

        $order->load('items');

        return response()->json([
            'success' => true,
            'message' => 'Delivery address updated successfully.',
            'order'   => $order->fresh(['items', 'returnRequest', 'returnRequest.orderItem', 'returnRequest.replacementOrder.items']),
        ]);
    }

    public function markDelivered(Request $request, $orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)->firstOrFail();
        $wasDelivered = $order->status === 'delivered';

        $order->update([
            'status'       => 'delivered',
            'delivered_at' => $request->input('delivered_at', now()),
        ]);

        if (!$wasDelivered) {
            OrderStatusNotificationJob::dispatch($order->id, 'delivered');
        }

        return response()->json(['success' => true, 'order' => $order]);
    }
}