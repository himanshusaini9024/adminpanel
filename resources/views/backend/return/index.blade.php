@extends('backend.layouts.master')

@section('title','Return Requests')

@section('main-content')
@if(session('success'))
<div class="alert alert-success">
    {{ session('success') }}
</div>
@endif

@if(session('error'))
<div class="alert alert-danger">
    {{ session('error') }}
</div>
@endif
<div class="card">
    <h5 class="card-header d-flex justify-content-between align-items-center">
        <span>Return Requests</span>
        <a href="{{ route('admin.returns.create') }}" class="btn btn-sm btn-primary">
            <i class="fas fa-plus"></i> Create Return / Exchange
        </a>
    </h5>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Order</th>
                        <th>Item</th>
                        <th>Customer</th>
                        <th>Pay</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Type</th>
                        <th>Exchange Size</th>
                        <th>Refund</th>
                        <th>Reverse AWB</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($returns as $return)
                    @php
                        $order = $return->order;
                        $item = $return->orderItem;
                        $isCod = strtolower((string) ($order->payment_method ?? '')) === 'cod'
                            || empty($order->razorpay_payment_id);
                        $itemGross = round(
                            (float) ($item->price ?? 0) * max(1, (int) ($item->quantity ?? 1)),
                            2
                        );
                        $extraCharge = round((float) ($return->extra_charge ?? 0), 2);
                        $refundAmount = $return->type === 'return'
                            ? round(max(0, $itemGross - $extraCharge), 2)
                            : $itemGross;
                        $refundPaymentKey = $isCod
                            ? 'cod'
                            : ($order->razorpay_payment_id ?: 'cod');
                    @endphp

                    <tr class="{{ ($return->type ?? '') === 'exchange' ? 'bg-warning' : '' }}">
                        <td>{{ $return->id }}</td>

                        <td>
                            #{{ $order->order_number ?? 'N/A' }}
                        </td>

                        <td>
                            <div class="small">
                                {{ $item->name ?? ('Item #'.$return->order_item_id) }}
                            </div>
                            <div class="text-muted small">
                                SKU: {{ $item->sku ?? '-' }}
                                · Qty {{ $item->quantity ?? 1 }}
                                · ₹{{ number_format($itemGross, 2) }}
                                @if($extraCharge > 0 && $return->type === 'return')
                                    <br><span class="text-danger">Fee: -₹{{ number_format($extraCharge, 2) }} → Net Refund: ₹{{ number_format($refundAmount, 2) }}</span>
                                @endif
                            </div>
                        </td>

                        <td>
                            {{ $order->first_name ?? '' }}
                            <div class="text-muted small">{{ $order->phone ?? '' }}</div>
                        </td>

                        <td>
                            @if($isCod)
                                <span class="badge badge-secondary">COD</span>
                                @if($return->type === 'return')
                                    <div class="small mt-1" style="max-width:180px;white-space:normal;">
                                        @if($return->refund_upi)
                                            <div><strong>UPI:</strong> {{ $return->refund_upi }}</div>
                                        @endif
                                        @if($return->refund_account_name || $return->refund_account_number)
                                            <div><strong>A/C:</strong> {{ $return->refund_account_name }}</div>
                                            <div>{{ $return->refund_bank_name }}</div>
                                            <div>{{ $return->refund_account_number }}</div>
                                            <div>IFSC {{ $return->refund_ifsc }}</div>
                                        @endif
                                        @if(!$return->refund_upi && !$return->refund_account_number)
                                            <div class="text-danger">Bank details missing</div>
                                        @endif
                                    </div>
                                @endif
                            @else
                                <span class="badge badge-info">Online</span>
                            @endif

                            @if($extraCharge > 0)
                                <div class="small mt-1">
                                    @if($return->type === 'return')
                                        <span class="badge badge-dark">Fee ₹{{ number_format($extraCharge, 0) }} (Deducted)</span>
                                    @elseif($return->extra_charge_status === 'paid')
                                        <span class="badge badge-success">Fee ₹{{ number_format($extraCharge, 0) }} Paid</span>
                                        @if($return->extra_charge_reference)
                                            <div class="text-muted small">Ref: {{ $return->extra_charge_reference }}</div>
                                        @endif
                                    @else
                                        <span class="badge badge-danger">Fee ₹{{ number_format($extraCharge, 0) }} Pending</span>
                                        <form method="POST" action="{{ route('admin.returns.markFeePaid', $return->id) }}" class="mt-1">
                                            @csrf
                                            <div class="input-group input-group-sm" style="max-width:190px;">
                                                <input type="text" name="extra_charge_reference" class="form-control form-control-sm" placeholder="UTR / Ref" required>
                                                <div class="input-group-append">
                                                    <button type="submit" class="btn btn-success btn-sm">Paid</button>
                                                </div>
                                            </div>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </td>

                        <td>
                            {{ $return->reason }}
                            @if($return->comment)
                                <div class="text-muted small">{{ \Illuminate\Support\Str::limit($return->comment, 60) }}</div>
                            @endif
                        </td>

                        <td>

                            @if($return->status == 'pending')
                            <span class="badge badge-warning">
                                Pending
                            </span>

                            @elseif($return->status == 'pickup_scheduled')

                            <span class="badge badge-info">
                                Pickup Scheduled
                            </span>

                            @elseif($return->status == 'pickup_failed')

                            <span class="badge badge-danger">
                                Pickup Failed
                            </span>
                            @if(!empty($return->refund_notes))
                                <div class="text-danger small mt-1" style="max-width:220px;white-space:normal;">
                                    {{ \Illuminate\Support\Str::limit($return->refund_notes, 140) }}
                                </div>
                            @endif

                              @elseif($return->status == 'picked_up')

                            <span class="badge badge-info">
                                picked up
                            </span>

                            @elseif($return->status == 'rejected')

                            <span class="badge badge-danger">
                                Rejected
                            </span>

                            @elseif($return->status == 'delivered')

                            <span class="badge badge-success">
                                Completed
                            </span>

                            @elseif($return->status == 'refunded')

                            <span class="badge badge-success">
                                Refunded
                            </span>

                            @else
                            <span class="badge badge-secondary">
                                {{ $return->status }}
                            </span>
                            @endif

                        </td>
                        <td>
                            <span class="badge badge-primary">
                                {{ $return->type ?? '-' }}
                            </span>
                        </td>

                           <td>
                            <span class="badge badge-primary">
                                {{ $return->exchange_size ?? '-' }}
                            </span>
                        </td>

                        <td>

                            @if($return->type == 'return')

                            @if($return->status == 'delivered')
                            <span class="badge badge-danger">
                                Ready For Refund
                            </span>

                            @elseif($return->status == 'refundprocess')
                            <span class="badge badge-success">
                                Refund Processing
                            </span>

                            @elseif($return->status == 'refunded')
                            <span class="badge badge-success">
                                Refunded
                            </span>
                            @endif

                            @else

                            @if($return->status == 'delivered')
                            <span class="badge badge-info">
                                Ready For Exchange
                            </span>

                            @elseif($return->status == 'replacement_created')
                            <span class="badge badge-primary">
                                Replacement Created
                            </span>

                            @elseif($return->status == 'replacement_shipped')
                            <span class="badge badge-success">
                                Replacement Shipped
                            </span>
                            @endif

                            @endif

                        </td>

                        <td>
                            {{ $return->reverse_awb ?? '-' }}
                        </td>

                        <td>

                            @if(in_array($return->status, ['pending', 'pickup_failed'], true))

                            <form
                                action="{{ url('admin/returns/'.$return->id.'/'.($return->orderItem->sku ?? $return->order->items->first()->sku ?? 'NOSKU').'/approve') }}"
                                method="POST"
                                style="display:inline-block">
                                @csrf

                                <button class="btn btn-success btn-sm">
                                    {{ $return->status === 'pickup_failed' ? 'Retry Pickup' : 'Approve' }}
                                </button>
                            </form>

                            @if($return->status === 'pending')
                            <form
                                action="{{ url('admin/returns/'.$return->id.'/reject') }}"
                                method="POST"
                                style="display:inline-block">
                                @csrf

                                <button class="btn btn-danger btn-sm">
                                    Reject
                                </button>
                            </form>
                            @endif

                            @elseif($return->status == 'delivered')

                            @if($return->type == 'return')
                            @php
                                $codPayHint = trim(collect([
                                    $return->refund_upi ? 'UPI '.$return->refund_upi : null,
                                    $return->refund_account_number
                                        ? ('A/C '.$return->refund_account_number.' / '.$return->refund_ifsc)
                                        : null,
                                ])->filter()->implode(' · '));
                            @endphp

                            <form
                                action="{{ url('admin/refund/'.$return->id.'/'.$refundPaymentKey.'/process') }}"
                                method="POST"
                                onsubmit="return confirm('{{ $isCod
                                    ? 'Confirm you paid ₹'.number_format($refundAmount, 2).' to customer'.($codPayHint !== '' ? ' ('.$codPayHint.')' : '').'?'
                                    : 'Refund ₹'.number_format($refundAmount, 2).' for this returned item via Razorpay?' }}');">

                                @csrf

                                <button
                                    class="btn btn-warning btn-sm"
                                    @if($isCod && $codPayHint === '')
                                        disabled
                                        title="Bank/UPI details missing"
                                    @endif
                                >
                                    {{ $isCod
                                        ? 'Mark COD Refund ₹'.number_format($refundAmount, 0)
                                        : 'Refund ₹'.number_format($refundAmount, 0) }}
                                </button>

                            </form>

                            @else

                            <form
                                action="{{ url('admin/exchange/'.$return->id.'/process') }}"
                                method="POST">

                                @csrf

                                <button class="btn btn-primary btn-sm">
                                    Create Replacement
                                </button>

                            </form>

                            @endif

                            @elseif($return->status == 'refunded')
                                <span class="badge badge-success">
                                    ₹{{ number_format((float) ($return->refund_amount ?? 0), 2) }}
                                    {{ $return->refund_method === 'cod_manual' ? 'COD' : 'Online' }}
                                </span>

                            @else

                            <span class="text-muted">
                                Processed
                            </span>

                            @endif

                        </td>
                    </tr>

                    @empty

                    <tr>
                        <td colspan="12" class="text-center">
                            No return requests found
                        </td>
                    </tr>

                    @endforelse

                </tbody>

            </table>
        </div>
    </div>
</div>

@endsection