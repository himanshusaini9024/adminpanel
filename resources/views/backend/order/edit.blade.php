@extends('backend.layouts.master')

@section('title','Order Detail')

@section('main-content')
<div class="card">
  <h5 class="card-header">
    Order Edit — #{{ $order->order_number }}
    @if($order->isExchangeReplacement())
      <span class="badge badge-warning">Exchange order</span>
    @endif
  </h5>
  <div class="card-body">
    @if($order->isExchangeReplacement())
      <div class="alert alert-warning">
        <strong>Exchange order.</strong>
        Replacement for
        @if($order->parentOrder)
          original order
          <a href="{{ route('order.show', $order->parentOrder->id) }}">#{{ $order->parentOrder->order_number }}</a>.
        @else
          an exchange request.
        @endif
      </div>
    @endif
    <div class="mb-4 p-3" style="background:#f8f9fa;border:1px solid #e3e6ea;border-radius:6px;">
      <div class="row">
        <div class="col-md-6 mb-2">
          <div class="small text-muted">Razorpay Order ID</div>
          <div style="word-break:break-all;">
            @if($order->razorpay_order_id)
              <code>{{ $order->razorpay_order_id }}</code>
            @else
              —
            @endif
          </div>
        </div>
        <div class="col-md-6 mb-2">
          <div class="small text-muted">Razorpay Payment ID</div>
          <div style="word-break:break-all;">
            @if($order->razorpay_payment_id)
              <code>{{ $order->razorpay_payment_id }}</code>
            @else
              —
            @endif
          </div>
        </div>
      </div>
    </div>
    <form action="{{route('order.update',$order->id)}}" method="POST">
      @csrf
      @method('PATCH')
      <div class="form-group">
        <label for="status">Status :</label>
        <select name="status" id="status" class="form-control">
          @foreach(\App\Models\Order::STATUS_LABELS as $value => $label)
            <option value="{{ $value }}" @selected($order->status === $value)>{{ $label }}</option>
          @endforeach
        </select>
        <small class="form-text text-muted">
          Shiprocket updates this automatically. Change it by hand only to correct it.
          Setting "Delivery attempt failed" or "Returning to warehouse (RTO)" notifies the customer.
        </small>
      </div>
      <button type="submit" class="btn btn-primary">Update</button>
    </form>
  </div>
</div>
@endsection

@push('styles')
<style>
    .order-info,.shipping-info{
        background:#ECECEC;
        padding:20px;
    }
    .order-info h4,.shipping-info h4{
        text-decoration: underline;
    }

</style>
@endpush
