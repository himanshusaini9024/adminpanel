@extends('backend.layouts.master')

@section('title','Create Return / Exchange')

@section('main-content')
@if(session('error'))
<div class="alert alert-danger">{{ session('error') }}</div>
@endif

@if($errors->any())
<div class="alert alert-danger">
    <ul class="mb-0 pl-3">
        @foreach($errors->all() as $err)
            <li>{{ $err }}</li>
        @endforeach
    </ul>
</div>
@endif

<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <div>
            <h6 class="m-0 font-weight-bold text-primary">Create Return / Exchange (Admin Override)</h6>
            <small class="text-muted">Works even if the customer has passed the delivery return/exchange window.</small>
        </div>
        <a href="{{ route('admin.returns') }}" class="btn btn-sm btn-secondary">Back to Returns</a>
    </div>

    <div class="card-body">
        {{-- Step 1: Find Order --}}
        <div class="form-row align-items-end mb-3">
            <div class="form-group col-md-4 mb-2">
                <label class="font-weight-bold">Order Number <span class="text-danger">*</span></label>
                <div class="input-group">
                    <input type="text" id="orderLookupInput" class="form-control"
                           placeholder="e.g. 157" value="{{ old('order_number_lookup', $prefillOrderNumber ?? '') }}">
                    <div class="input-group-append">
                        <button type="button" id="orderLookupBtn" class="btn btn-primary">
                            <i class="fas fa-search"></i> Find
                        </button>
                    </div>
                </div>
            </div>

            <div class="form-group col-md-5 mb-2">
                <label class="font-weight-bold">Or Pick Recent Order</label>
                <select id="recentOrderSelect" class="form-control">
                    <option value="">-- Select a recent order --</option>
                    @foreach($recentOrders as $ro)
                        <option value="{{ $ro->order_number }}"
                            {{ ($prefillOrderNumber ?? '') == $ro->order_number ? 'selected' : '' }}>
                            #{{ $ro->order_number }} — {{ trim($ro->first_name . ' ' . $ro->last_name) }} ({{ $ro->phone }}) [{{ $ro->status }}]
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div id="lookupError" class="alert alert-danger d-none"></div>

        <div id="orderSummaryBox" class="alert alert-light border d-none mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center">
                <div>
                    <strong>Order #<span id="sumOrderNo"></span></strong> —
                    <span id="sumCustomer"></span> (<span id="sumPhone"></span>)
                    <div class="small text-muted mt-1">
                        Status: <span id="sumStatus" class="font-weight-bold"></span> ·
                        Payment: <span id="sumPayment" class="font-weight-bold"></span> ·
                        Delivered: <span id="sumDelivered"></span>
                    </div>
                </div>
                <div id="sumWindowBadge"></div>
            </div>
        </div>

        {{-- Step 2: Return / Exchange Form --}}
        <form method="POST" action="{{ route('admin.returns.store') }}" id="adminReturnForm" class="d-none">
            @csrf
            <input type="hidden" name="order_id" id="orderIdField" value="{{ old('order_id') }}">

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label class="font-weight-bold">Select Product Item <span class="text-danger">*</span></label>
                    <select name="order_item_id" id="orderItemSelect" class="form-control" required>
                        <option value="">-- Select item --</option>
                    </select>
                </div>

                <div class="form-group col-md-3">
                    <label class="font-weight-bold">Request Type <span class="text-danger">*</span></label>
                    <select name="type" id="returnTypeSelect" class="form-control" required>
                        <option value="return" {{ old('type') === 'return' ? 'selected' : '' }}>Return (Refund)</option>
                        <option value="exchange" {{ old('type') === 'exchange' ? 'selected' : '' }}>Exchange (New Size)</option>
                    </select>
                </div>

                <div class="form-group col-md-3 d-none" id="exchangeSizeGroup">
                    <label class="font-weight-bold">Exchange Size <span class="text-danger">*</span></label>
                    <select name="exchange_size" id="exchangeSizeSelect" class="form-control">
                        <option value="">-- Select size --</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label class="font-weight-bold">Reason <span class="text-danger">*</span></label>
                    <input type="text" name="reason" id="reasonInput" class="form-control"
                           list="commonReturnReasons"
                           value="{{ old('reason') }}"
                           placeholder="e.g. Size issue, Special customer exception, Defective" required>
                    <datalist id="commonReturnReasons">
                        <option value="Size issue">
                        <option value="Fit not as expected">
                        <option value="Special customer exception">
                        <option value="Damaged / defective item">
                        <option value="Wrong item delivered">
                        <option value="Customer requested return">
                    </datalist>
                </div>

                <div class="form-group col-md-6">
                    <label class="font-weight-bold">Comment / Admin Note</label>
                    <input type="text" name="comment" class="form-control"
                           value="{{ old('comment') }}"
                           placeholder="Optional note (defaults to: Created by admin)">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-4">
                    <label class="font-weight-bold">Extra Charge / Fee (₹)</label>
                    <input type="number" name="extra_charge" id="extraChargeInput" class="form-control"
                           min="0" step="0.01" value="{{ old('extra_charge', 0) }}"
                           placeholder="e.g. 200">
                    <small class="text-muted" id="extraChargeHint">
                        Return: deducted from refund. Exchange: pre-collected via UPI / Razorpay link.
                    </small>
                </div>

                <div class="form-group col-md-5 d-none" id="extraChargeRefGroup">
                    <label class="font-weight-bold">Fee Payment Reference (UPI / Razorpay Link)</label>
                    <input type="text" name="extra_charge_reference" class="form-control"
                           value="{{ old('extra_charge_reference') }}"
                           placeholder="Leave blank if customer hasn't paid yet">
                    <small class="text-muted">If filled now, fee is marked Paid immediately; otherwise mark Paid later on the Returns list.</small>
                </div>
            </div>

            {{-- Optional COD Refund Details --}}
            <div id="codBankSection" class="border rounded p-3 mb-3 bg-light d-none">
                <h6 class="font-weight-bold mb-2">COD Refund Details <small class="text-muted font-weight-normal">(optional — can also be added later)</small></h6>
                <div class="form-row">
                    <div class="form-group col-md-4 mb-2">
                        <label class="small mb-1">UPI ID</label>
                        <input type="text" name="refund_upi" class="form-control form-control-sm" value="{{ old('refund_upi') }}" placeholder="name@upi">
                    </div>
                    <div class="form-group col-md-4 mb-2">
                        <label class="small mb-1">Account Holder Name</label>
                        <input type="text" name="refund_account_name" class="form-control form-control-sm" value="{{ old('refund_account_name') }}">
                    </div>
                    <div class="form-group col-md-4 mb-2">
                        <label class="small mb-1">Bank Name</label>
                        <input type="text" name="refund_bank_name" class="form-control form-control-sm" value="{{ old('refund_bank_name') }}">
                    </div>
                    <div class="form-group col-md-4 mb-0">
                        <label class="small mb-1">Account Number</label>
                        <input type="text" name="refund_account_number" class="form-control form-control-sm" value="{{ old('refund_account_number') }}">
                    </div>
                    <div class="form-group col-md-4 mb-0">
                        <label class="small mb-1">IFSC Code</label>
                        <input type="text" name="refund_ifsc" class="form-control form-control-sm" value="{{ old('refund_ifsc') }}">
                    </div>
                </div>
            </div>

            <div class="form-group form-check">
                <input type="hidden" name="notify_customer" value="0">
                <input type="checkbox" name="notify_customer" value="1" class="form-check-input" id="notifyCustomerCheck" checked>
                <label class="form-check-label" for="notifyCustomerCheck">Send email / WhatsApp notification to customer</label>
            </div>

            <button type="submit" class="btn btn-success">
                <i class="fas fa-check"></i> Create Return / Exchange Request
            </button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var lookupUrl = "{{ route('admin.returns.orderLookup') }}";
    var currentOrder = null;
    var currentItems = [];

    function updateTypeUI() {
        var type = $('#returnTypeSelect').val();
        var isExchange = type === 'exchange';
        $('#exchangeSizeGroup').toggleClass('d-none', !isExchange);
        $('#exchangeSizeSelect').prop('required', isExchange);

        var showCod = !isExchange && currentOrder && currentOrder.is_cod;
        $('#codBankSection').toggleClass('d-none', !showCod);

        var fee = parseFloat($('#extraChargeInput').val() || '0');
        $('#extraChargeRefGroup').toggleClass('d-none', !(isExchange && fee > 0));
    }

    function populateSizes() {
        var itemId = parseInt($('#orderItemSelect').val(), 10);
        var item = currentItems.find(function (i) { return i.id === itemId; });
        var sizes = (item && item.sizes && item.sizes.length) ? item.sizes : ['S', 'M', 'L', 'XL', 'XXL'];
        var $sel = $('#exchangeSizeSelect');
        $sel.empty().append('<option value="">-- Select size --</option>');
        sizes.forEach(function (s) {
            var label = (item && item.size && s === item.size) ? (s + ' (current)') : s;
            $sel.append($('<option>').val(s).text(label));
        });
    }

    function loadOrder(orderNo) {
        orderNo = $.trim(orderNo || '');
        if (!orderNo) return;

        $('#lookupError').addClass('d-none').text('');
        $('#orderLookupBtn').prop('disabled', true);

        $.getJSON(lookupUrl, { q: orderNo })
            .done(function (res) {
                currentOrder = res.order;
                currentItems = res.items || [];

                $('#orderIdField').val(currentOrder.id);
                $('#sumOrderNo').text(currentOrder.order_number);
                $('#sumCustomer').text(currentOrder.customer_name || 'Customer');
                $('#sumPhone').text(currentOrder.phone || '-');
                $('#sumStatus').text(currentOrder.status || '-');
                $('#sumPayment').text(currentOrder.payment_method || '-');
                $('#sumDelivered').text(currentOrder.delivered_at || 'Not recorded');

                if (currentOrder.within_return_window) {
                    $('#sumWindowBadge').html('<span class="badge badge-success">Within return window</span>');
                } else {
                    $('#sumWindowBadge').html('<span class="badge badge-warning">Past return window — Admin override enabled</span>');
                }

                var $itemSel = $('#orderItemSelect');
                $itemSel.empty().append('<option value="">-- Select item --</option>');
                currentItems.forEach(function (item) {
                    var label = item.name + ' (SKU: ' + (item.sku || '-') + ', Size: ' + (item.size || '-') + ', Qty: ' + item.quantity + ', ₹' + item.price + ')';
                    if (item.has_active_return) {
                        label += ' [Already has active return]';
                    }
                    var $opt = $('<option>').val(item.id).text(label);
                    if (item.has_active_return) {
                        $opt.prop('disabled', true);
                    }
                    $itemSel.append($opt);
                });

                // Auto-select first available item if only one exists
                var firstAvailable = currentItems.find(function (i) { return !i.has_active_return; });
                if (firstAvailable && currentItems.length === 1) {
                    $itemSel.val(firstAvailable.id);
                }

                populateSizes();
                updateTypeUI();

                $('#orderSummaryBox').removeClass('d-none');
                $('#adminReturnForm').removeClass('d-none');
            })
            .fail(function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Order not found.';
                $('#lookupError').removeClass('d-none').text(msg);
                $('#orderSummaryBox').addClass('d-none');
                $('#adminReturnForm').addClass('d-none');
            })
            .always(function () {
                $('#orderLookupBtn').prop('disabled', false);
            });
    }

    $('#orderLookupBtn').on('click', function () {
        loadOrder($('#orderLookupInput').val());
    });

    $('#orderLookupInput').on('keypress', function (e) {
        if (e.which === 13) {
            e.preventDefault();
            loadOrder($(this).val());
        }
    });

    $('#recentOrderSelect').on('change', function () {
        var val = $(this).val();
        if (val) {
            $('#orderLookupInput').val(val);
            loadOrder(val);
        }
    });

    $('#returnTypeSelect').on('change', updateTypeUI);
    $('#extraChargeInput').on('input change', updateTypeUI);
    $('#orderItemSelect').on('change', populateSizes);

    // Auto-load if prefilled via ?order_number=... or ?order_id=...
    var initial = $.trim($('#orderLookupInput').val());
    if (initial) {
        loadOrder(initial);
    }
})();
</script>
@endpush
