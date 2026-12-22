@extends('backend.layouts.master')

@section('title','Order Detail')

@section('main-content')
<div class="card">
<h5 class="card-header">Order
     <a href="{{ route('order.pdf', $order->id) }}" class="btn btn-sm btn-primary shadow-sm float-right">
       <i class="fas fa-file-invoice fa-sm text-white-50"></i> Generate Invoice
     </a>
     <a href="{{ route('admin.returns.create', ['order_number' => $order->order_number]) }}" class="btn btn-sm btn-warning shadow-sm float-right mr-2">
       <i class="fas fa-undo fa-sm"></i> Create Return / Exchange
     </a>
  </h5>
  <div class="card-body">
    @include('backend.layouts.notification')
    @if($order->isExchangeReplacement())
      <div class="alert alert-warning">
        <strong>Exchange order.</strong>
        This is a replacement shipment
        @if($order->parentOrder)
          for original order
          <a href="{{ route('order.show', $order->parentOrder->id) }}">#{{ $order->parentOrder->order_number }}</a>.
        @else
          created from an exchange request.
        @endif
      </div>
    @endif
    @if($errors->any())
      <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    @if($order && in_array($order->status, ['undelivered', 'rto', 'rto_delivered', 'lost'], true))
      @php $prepaid = $order->payment_status === 'paid' && $order->payment_method !== 'cod'; @endphp
      <div class="alert {{ $order->status === 'undelivered' ? 'alert-warning' : 'alert-danger' }}">
        <h6 class="font-weight-bold mb-1">{{ $order->status_label }}</h6>
        @if($order->courier_remark)
          <p class="mb-1">Courier remark: <strong>{{ $order->courier_remark }}</strong></p>
        @endif
        <p class="mb-0">
          @switch($order->status)
            @case('undelivered')
              The courier will retry. Contact the customer and, if needed, update the address or reattempt
              date in Shiprocket (NDR section) before it turns into an RTO.
              @break
            @case('rto')
              The parcel is coming back to the warehouse. The customer has been informed.
              @break
            @case('rto_delivered')
              The parcel is back at the warehouse. Check the product, then
              {{ $prepaid ? 'refund the customer or re-ship the order (paid online).' : 'cancel the order or re-ship it if the customer still wants it (COD: no payment was collected).' }}
              @break
            @case('lost')
              Raise a claim with Shiprocket and arrange a replacement or refund for the customer.
              @break
          @endswitch
        </p>
      </div>
    @endif

    @if($order && $order->isAwaitingBankPayment())
    <div class="alert alert-warning">
      <h6 class="font-weight-bold mb-2">Waiting for bank transfer</h6>
      <p class="mb-3">This order has not been sent to Shiprocket yet. Once the money is in your account, record it here and it is booked for delivery.</p>
      <form method="POST" action="{{ route('order.mark-paid', $order->id) }}" enctype="multipart/form-data" class="form-row align-items-end"
            onsubmit="this.querySelector('button[type=submit]').disabled = true;">
        @csrf
        <div class="form-group col-md-3 mb-2">
          <label class="small mb-1">UTR / transaction reference <span class="text-danger">*</span></label>
          <input type="text" name="payment_reference" value="{{ old('payment_reference') }}" class="form-control form-control-sm" required>
        </div>
        <div class="form-group col-md-3 mb-2">
          <label class="small mb-1">Payment date</label>
          <input type="datetime-local" name="paid_at" class="form-control form-control-sm">
        </div>
        <div class="form-group col-md-3 mb-2">
          <label class="small mb-1">Payment screenshot</label>
          <input type="file" name="payment_proof" class="form-control-file" accept="image/*,application/pdf">
        </div>
        <div class="form-group col-md-3 mb-2">
          <button type="submit" class="btn btn-success btn-sm btn-block">Mark as paid</button>
        </div>
      </form>
    </div>
    @endif

    @if($order)
    <table class="table table-striped table-hover">
      <thead>
        <tr>
            <th>S.N.</th>
            <th>Order No.</th>
            <th>Name</th>
            <th>Email</th>
            <th>Quantity</th>
            <th>Total Amount</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <tr>
            <td>{{$order->id}}</td>
            <td>{{$order->order_number}}</td>
            <td>{{$order->first_name}} {{$order->last_name}}</td>
            <td>{{$order->email}}</td>
            <td>{{$order->quantity}}</td>
            <td>₹{{number_format($order->total_amount,2)}}</td>
            <td>
                @include('backend.order.partials.status-badge', ['order' => $order])
            </td>
            <td>
                <a href="{{ route('order.pdf', $order->id) }}" class="btn btn-success btn-sm float-left mr-1" style="height:30px; width:30px;border-radius:50%" data-toggle="tooltip" title="Invoice" data-placement="bottom"><i class="fas fa-file-invoice"></i></a>
                <a href="{{route('order.edit',$order->id)}}" class="btn btn-primary btn-sm float-left mr-1" style="height:30px; width:30px;border-radius:50%" data-toggle="tooltip" title="edit" data-placement="bottom"><i class="fas fa-edit"></i></a>
                <form method="POST" action="{{route('order.destroy',[$order->id])}}">
                  @csrf
                  @method('delete')
                      <button class="btn btn-danger btn-sm dltBtn" data-id={{$order->id}} style="height:30px; width:30px;border-radius:50%" data-toggle="tooltip" data-placement="bottom" title="Delete"><i class="fas fa-trash-alt"></i></button>
                </form>
            </td>

        </tr>
      </tbody>
    </table>

    <section class="confirmation_part section_padding">
      <div class="order_boxes">
        <div class="row">
          <div class="col-lg-6 col-lx-4">
            <div class="order-info">
              <h4 class="text-center pb-4">ORDER INFORMATION</h4>
              <table class="table">
                    <tr class="">
                        <td>Order Number</td>
                        <td> : {{$order->order_number}}</td>
                    </tr>
                    <tr>
                        <td>Order Date</td>
                        <td> : {{$order->created_at->format('D d M, Y')}} at {{$order->created_at->format('g : i a')}} </td>
                    </tr>
                    <tr>
                        <td>Quantity</td>
                        <td> : {{$order->quantity}}</td>
                    </tr>
                    <tr>
                        <td>Order Status</td>
                        <td> : {{ $order->status_label }}</td>
                    </tr>
                    @if($order->shipping_status || $order->awb_code)
                    <tr>
                        <td>Courier</td>
                        <td> : {{ $order->courier_name ?: '—' }} @if($order->awb_code) (AWB <code>{{ $order->awb_code }}</code>) @endif</td>
                    </tr>
                    <tr>
                        <td>Shiprocket Status</td>
                        <td> : {{ $order->shipping_status ?: '—' }}</td>
                    </tr>
                    @endif
                    @if($order->courier_remark)
                    <tr>
                        <td>Courier Remark</td>
                        <td> : {{ $order->courier_remark }}</td>
                    </tr>
                    @endif
                    @if($order->rto_initiated_at)
                    <tr>
                        <td>RTO Started</td>
                        <td> : {{ $order->rto_initiated_at->format('d M Y, g:i a') }}</td>
                    </tr>
                    @endif
                    @if($order->rto_delivered_at)
                    <tr>
                        <td>Back at Warehouse</td>
                        <td> : {{ $order->rto_delivered_at->format('d M Y, g:i a') }}</td>
                    </tr>
                    @endif
                 
                    <tr>
                      <td>Sub Total</td>
                      <td> : ₹ {{number_format($order->sub_total,2)}}</td>
                    </tr>
                    <tr>
                      <td>Coupon</td>
                      <td> : ₹ {{number_format($order->coupon,2)}}</td>
                    </tr>
                    @if(($order->cod_charge ?? 0) > 0)
                    <tr>
                        <td>COD Charges</td>
                        <td> : ₹ {{number_format($order->cod_charge,2)}}</td>
                    </tr>
                    @endif
                    <tr>
                        <td>Total Amount</td>
                        <td> : ₹ {{number_format($order->total_amount,2)}}</td>
                    </tr>
                    <tr>
                        <td>Order Type</td>
                        <td> :
                          @if($order->isExchangeReplacement())
                            <span class="badge badge-warning">Exchange order</span>
                            @if($order->parentOrder)
                              (original #{{ $order->parentOrder->order_number }})
                            @endif
                          @else
                            Normal
                          @endif
                        </td>
                    </tr>
                    <tr>
                        <td>Order Source</td>
                        <td> : {{ $order->source_label }}</td>
                    </tr>
                    <tr>
                        <td>Payment Method</td>
                        <td> : {{ $order->payment_method_label }}</td>
                    </tr>
                    <tr>
                        <td>Payment Status</td>
                        <td> : {{$order->payment_status}}
                          @if($order->paid_at) ({{ $order->paid_at->format('d M Y, g:i a') }}) @endif
                        </td>
                    </tr>
                    <tr>
                        <td>Razorpay Order ID</td>
                        <td> : @if($order->razorpay_order_id)<code>{{ $order->razorpay_order_id }}</code>@else — @endif</td>
                    </tr>
                    <tr>
                        <td>Razorpay Payment ID</td>
                        <td> : @if($order->razorpay_payment_id)<code>{{ $order->razorpay_payment_id }}</code>@else — @endif</td>
                    </tr>
                    @if($order->payment_reference)
                    <tr>
                        <td>UTR / Reference</td>
                        <td> : <code>{{ $order->payment_reference }}</code></td>
                    </tr>
                    @endif
                    @if($order->payment_proof)
                    <tr>
                        <td>Payment Screenshot</td>
                        <td> : <a href="{{ route('order.payment-proof', $order->id) }}" target="_blank" rel="noopener">View</a></td>
                    </tr>
                    @endif
                    @if($order->admin_note)
                    <tr>
                        <td>Internal Note</td>
                        <td> : {!! nl2br(e($order->admin_note)) !!}</td>
                    </tr>
                    @endif
              </table>
            </div>
          </div>

          <div class="col-lg-6 col-lx-4">
            <div class="shipping-info">
              <h4 class="text-center pb-4">SHIPPING INFORMATION</h4>
              <table class="table">
                    <tr class="">
                        <td>Full Name</td>
                        <td> : {{$order->first_name}} </td>
                    </tr>
                    <tr>
                        <td>Email</td>
                        <td> : {{$order->email}}</td>
                    </tr>
                    <tr>
                        <td>Phone No.</td>
                        <td> : {{$order->phone}}</td>
                    </tr>
                    <tr>
                        <td>Address</td>
                        <td> : {{ collect([$order->address1, $order->address2, $order->city, $order->state])->filter()->implode(', ') }}</td>
                    </tr>
                    <tr>
                        <td>City</td>
                        <td> : {{ $order->city ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td>State</td>
                        <td> : {{ $order->state ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td>Country</td>
                        <td> : {{$order->country}}</td>
                    </tr>
                    <tr>
                        <td>Post Code</td>
                        <td> : {{$order->post_code}}</td>
                    </tr>
              </table>
            </div>
          </div>
        </div>

        {{-- Ordered products --}}
        <div class="row mt-4">
          <div class="col-12">
            <div class="order-items-info">
              <h4 class="text-center pb-3">ORDERED PRODUCTS</h4>
              @php
                $lineItems = $order->items;
                if ($lineItems->isEmpty() && $order->cart_info) {
                  $lineItems = $order->cart_info;
                }
              @endphp
              @if($lineItems->isNotEmpty())
              <div class="table-responsive">
                <table class="table table-bordered table-hover mb-0">
                  <thead class="thead-light">
                    <tr>
                      <th style="width:80px;">Image</th>
                      <th>Product</th>
                      <th>Size</th>
                      <th>Color</th>
                      <th>SKU</th>
                      <th class="text-right">Price</th>
                      <th class="text-center">Qty</th>
                      <th class="text-right">Total</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach($lineItems as $item)
                      @php
                        $name = $item->name
                          ?? optional($item->product)->title
                          ?? optional($item->product)->name
                          ?? 'Product';
                        $image = $item->image
                          ?? optional($item->product)->photo
                          ?? null;
                        if (is_string($image) && str_starts_with(trim($image), '[')) {
                          $decoded = json_decode($image, true);
                          $image = is_array($decoded) ? ($decoded[0] ?? null) : $image;
                        }
                        $imgUrl = $image
                          ? (function_exists('media_url') ? media_url($image) : $image)
                          : asset('backend/img/thumbnail-default.jpg');
                        $size = $item->size ?? '—';
                        $color = $item->color ?? '—';
                        $sku = $item->sku ?? '—';
                        $price = (float) ($item->price ?? 0);
                        $qty = (int) ($item->quantity ?? $item->qty ?? 1);
                        $lineTotal = $price * $qty;
                      @endphp
                      <tr>
                        <td>
                          <img src="{{ $imgUrl }}" alt="{{ $name }}"
                               style="width:64px;height:64px;object-fit:cover;border-radius:4px;background:#eee;">
                        </td>
                        <td>{{ $name }}</td>
                        <td>{{ $size ?: '—' }}</td>
                        <td>{{ $color ?: '—' }}</td>
                        <td><code>{{ $sku ?: '—' }}</code></td>
                        <td class="text-right">₹{{ number_format($price, 2) }}</td>
                        <td class="text-center">{{ $qty }}</td>
                        <td class="text-right">₹{{ number_format($lineTotal, 2) }}</td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
              @else
                <p class="text-muted text-center mb-0">No products found for this order.</p>
              @endif
            </div>
          </div>
        </div>
      </div>
    </section>
    @endif

  </div>
</div>
@endsection

@push('styles')
<style>
    .order-info,.shipping-info,.order-items-info{
        background:#ECECEC;
        padding:20px;
    }
    .order-info h4,.shipping-info h4,.order-items-info h4{
        text-decoration: underline;
    }

</style>
@endpush
