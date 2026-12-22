@extends('backend.layouts.master')

@section('main-content')
 <!-- DataTales Example -->
 <div class="card shadow mb-4">
     <div class="row">
         <div class="col-md-12">
            @include('backend.layouts.notification')
         </div>
     </div>
    <div class="card-header py-3">
      <h6 class="m-0 font-weight-bold text-primary float-left">Order Lists</h6>
      <a href="{{ route('manual-order.create') }}" class="btn btn-sm btn-primary float-right"><i class="fas fa-plus"></i> Create order (WhatsApp / bank transfer)</a>
    </div>
    <div class="card-body">
      @php $filters = $filters ?? []; @endphp
      <form method="get" action="{{ route('order.index') }}" class="mb-3 order-filters">
        <div class="form-row align-items-end">
          <div class="form-group col-md-3 mb-2">
            <label class="small mb-1">Search</label>
            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm"
                   placeholder="Order no, name, email, phone, AWB">
          </div>
          <div class="form-group col-md-2 mb-2">
            <label class="small mb-1">Status</label>
            <select name="status" class="form-control form-control-sm">
              <option value="">All statuses</option>
              @foreach(\App\Models\Order::STATUS_LABELS as $value => $label)
                <option value="{{ $value }}" {{ ($filters['status'] ?? '') === $value ? 'selected' : '' }}>{{ $label }}</option>
              @endforeach
            </select>
          </div>
          <div class="form-group col-md-2 mb-2">
            <label class="small mb-1">Payment</label>
            <select name="payment_method" class="form-control form-control-sm">
              <option value="">All methods</option>
              @foreach(\App\Models\Order::PAYMENT_METHOD_LABELS as $value => $label)
                <option value="{{ $value }}" {{ ($filters['payment_method'] ?? '') === $value ? 'selected' : '' }}>{{ $label }}</option>
              @endforeach
            </select>
          </div>
          <div class="form-group col-md-1 mb-2">
            <label class="small mb-1">Paid?</label>
            <select name="payment_status" class="form-control form-control-sm">
              <option value="">All</option>
              <option value="paid" {{ ($filters['payment_status'] ?? '') === 'paid' ? 'selected' : '' }}>Paid</option>
              <option value="unpaid" {{ ($filters['payment_status'] ?? '') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
            </select>
          </div>
          <div class="form-group col-md-2 mb-2">
            <label class="small mb-1">Type</label>
            <select name="order_type" class="form-control form-control-sm">
              <option value="">All orders</option>
              <option value="exchange" {{ ($filters['order_type'] ?? '') === 'exchange' ? 'selected' : '' }}>Exchange orders</option>
            </select>
          </div>
          <div class="form-group col-md-2 mb-2">
            <label class="small mb-1">Source</label>
            <select name="order_source" class="form-control form-control-sm">
              <option value="">All sources</option>
              @foreach(\App\Models\Order::SOURCE_LABELS as $value => $label)
                <option value="{{ $value }}" {{ ($filters['order_source'] ?? '') === $value ? 'selected' : '' }}>{{ $label }}</option>
              @endforeach
            </select>
          </div>
          <div class="form-group col-md-2 mb-2">
            <label class="small mb-1">Sort</label>
            <select name="sort" class="form-control form-control-sm">
              <option value="newest" {{ ($filters['sort'] ?? 'newest') === 'newest' ? 'selected' : '' }}>Newest first</option>
              <option value="oldest" {{ ($filters['sort'] ?? '') === 'oldest' ? 'selected' : '' }}>Oldest first</option>
              <option value="amount_high" {{ ($filters['sort'] ?? '') === 'amount_high' ? 'selected' : '' }}>Amount: high → low</option>
              <option value="amount_low" {{ ($filters['sort'] ?? '') === 'amount_low' ? 'selected' : '' }}>Amount: low → high</option>
              <option value="name_az" {{ ($filters['sort'] ?? '') === 'name_az' ? 'selected' : '' }}>Name A–Z</option>
            </select>
          </div>
        </div>
        <div class="form-row align-items-end">
          <div class="form-group col-md-2 mb-2">
            <label class="small mb-1">From date</label>
            <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control form-control-sm">
          </div>
          <div class="form-group col-md-2 mb-2">
            <label class="small mb-1">To date</label>
            <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control form-control-sm">
          </div>
          <div class="form-group col-md-4 mb-2">
            <button type="submit" class="btn btn-primary btn-sm mr-1"><i class="fas fa-filter"></i> Apply</button>
            <a href="{{ route('order.index') }}" class="btn btn-secondary btn-sm">Reset</a>
            <span class="text-muted small ml-2">{{ $orders->total() }} order(s)</span>
          </div>
        </div>
      </form>

      <div class="table-responsive">
        @if(count($orders)>0)
        <table class="table table-bordered table-sm" id="order-dataTable" width="100%" cellspacing="0">
          <thead>
            <tr>
              <th>ID</th>
              <th>Order No.</th>
              <th>Name</th>
              <th>City</th>
              <th>Phone / Email</th>
              <th>Qty</th>
              <th>Payment</th>
              <th>Total</th>
              <th>Status</th>
              <th>Date</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            @foreach($orders as $order)
                <tr @if($order->isExchangeReplacement()) style="background:#fff4d6;" @endif>
                    <td>{{$order->id}}</td>
                    <td>
                        <strong>{{$order->order_number}}</strong>
                        @if($order->isExchangeReplacement())
                          <br><span class="badge badge-warning">Exchange order</span>
                          @if($order->parentOrder)
                            <br><small class="text-muted">From #{{ $order->parentOrder->order_number }}</small>
                          @endif
                        @endif
                        @if(($order->order_source ?? 'website') !== 'website')
                          <br><span class="badge badge-info">{{ $order->source_label }}</span>
                        @endif
                        @if($order->awb_code)
                          <br><small class="text-muted">AWB {{ $order->awb_code }}</small>
                        @endif
                    </td>
                    <td>{{ $order->first_name ?: '—' }}</td>
                    <td>{{ $order->city ?: '—' }}</td>
                    <td>
                      @if($order->phone)<div>{{ $order->phone }}</div>@endif
                      @if($order->email)<small class="text-muted">{{ $order->email }}</small>@endif
                    </td>
                    <td>{{$order->quantity}}</td>
                    <td>
                      {{ $order->payment_method_label }}
                      <br>
                      @if($order->payment_status === 'paid')
                        <span class="badge badge-success">Paid</span>
                      @else
                        <span class="badge badge-warning">{{ ucfirst($order->payment_status ?: 'unpaid') }}</span>
                      @endif
                      @if($order->razorpay_order_id || $order->razorpay_payment_id)
                        <div class="small text-muted mt-1" style="max-width:220px;word-break:break-all;">
                          @if($order->razorpay_order_id)
                            <div>Order: {{ $order->razorpay_order_id }}</div>
                          @endif
                          @if($order->razorpay_payment_id)
                            <div>Pay: {{ $order->razorpay_payment_id }}</div>
                          @endif
                        </div>
                      @endif
                    </td>
                    <td>₹{{number_format($order->total_amount,2)}}</td>
                    <td>
                        @include('backend.order.partials.status-badge', ['order' => $order])
                    </td>
                    <td>{{ optional($order->created_at)->format('d M Y, g:i a') }}</td>
                    <td style="white-space:nowrap">
                        <a href="{{route('order.show',$order->id)}}" class="btn btn-warning btn-sm" style="height:30px; width:30px;border-radius:50%" data-toggle="tooltip" title="view" data-placement="bottom"><i class="fas fa-eye"></i></a>
                        <a href="{{route('order.pdf',$order->id)}}" class="btn btn-success btn-sm" style="height:30px; width:30px;border-radius:50%" data-toggle="tooltip" title="Invoice" data-placement="bottom"><i class="fas fa-file-invoice"></i></a>
                        <a href="{{route('order.edit',$order->id)}}" class="btn btn-primary btn-sm" style="height:30px; width:30px;border-radius:50%" data-toggle="tooltip" title="edit" data-placement="bottom"><i class="fas fa-edit"></i></a>
                        @if(Auth::id() == 1)
                        <form method="POST" action="{{route('order.destroy',[$order->id])}}" class="d-inline">
                          @csrf
                          @method('delete')
                              <button class="btn btn-danger btn-sm dltBtn" data-id={{$order->id}} style="height:30px; width:30px;border-radius:50%" data-toggle="tooltip" data-placement="bottom" title="Delete"><i class="fas fa-trash-alt"></i></button>
                        </form>
                        @endif
                    </td>
                </tr>
            @endforeach
          </tbody>
        </table>
        <span style="float:right">{{$orders->links()}}</span>
        @else
          <h6 class="text-center">No orders found for these filters.</h6>
        @endif
      </div>
    </div>
</div>
@endsection

@push('styles')
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css" />
  <style>
    .order-filters .form-control-sm { min-height: 31px; }
  </style>
@endpush

@push('scripts')
  <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/2.1.2/sweetalert.min.js"></script>
  <script>
      $(document).ready(function(){
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
          $('.dltBtn').click(function(e){
            var form=$(this).closest('form');
              e.preventDefault();
              swal({
                    title: "Are you sure?",
                    text: "Once deleted, you will not be able to recover this data!",
                    icon: "warning",
                    buttons: true,
                    dangerMode: true,
                })
                .then((willDelete) => {
                    if (willDelete) {
                       form.submit();
                    } else {
                        swal("Your data is safe!");
                    }
                });
          })
      })
  </script>
@endpush
