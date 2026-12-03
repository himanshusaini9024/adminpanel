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
      <h6 class="m-0 font-weight-bold text-primary float-left">Product Lists</h6>
      <a href="{{route('product.create')}}" class="btn btn-primary btn-sm float-right" data-toggle="tooltip" data-placement="bottom" title="Add Product"><i class="fas fa-plus"></i> Add Product</a>
      <a href="{{route('product.bulk.index')}}" class="btn btn-outline-primary btn-sm float-right mr-2"><i class="fas fa-file-upload"></i> Bulk Upload</a>
    </div>
    <div class="card-body">
      @php $filters = $filters ?? []; @endphp
      <form method="get" action="{{ route('product.index') }}" class="mb-3 product-filters">
        <div class="form-row align-items-end">
          <div class="form-group col-md-3 mb-2">
            <label class="small mb-1">Search</label>
            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm"
                   placeholder="Title, SKU, slug, color">
          </div>
          <div class="form-group col-md-2 mb-2">
            <label class="small mb-1">Category</label>
            <select name="category_id" class="form-control form-control-sm">
              <option value="">All categories</option>
              @foreach(($categories ?? []) as $cat)
                <option value="{{ $cat->id }}" {{ (string)($filters['category_id'] ?? '') === (string)$cat->id ? 'selected' : '' }}>
                  {{ $cat->title }}
                </option>
              @endforeach
            </select>
          </div>
          <div class="form-group col-md-1 mb-2">
            <label class="small mb-1">Status</label>
            <select name="status" class="form-control form-control-sm">
              <option value="">All</option>
              <option value="active" {{ ($filters['status'] ?? '') === 'active' ? 'selected' : '' }}>Active</option>
              <option value="inactive" {{ ($filters['status'] ?? '') === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
          </div>
          <div class="form-group col-md-1 mb-2">
            <label class="small mb-1">Stock</label>
            <select name="stock" class="form-control form-control-sm">
              <option value="">All</option>
              <option value="in" {{ ($filters['stock'] ?? '') === 'in' ? 'selected' : '' }}>In stock</option>
              <option value="out" {{ ($filters['stock'] ?? '') === 'out' ? 'selected' : '' }}>Out of stock</option>
            </select>
          </div>
          <div class="form-group col-md-1 mb-2">
            <label class="small mb-1">Featured</label>
            <select name="is_featured" class="form-control form-control-sm">
              <option value="">All</option>
              <option value="1" {{ ($filters['is_featured'] ?? '') === '1' ? 'selected' : '' }}>Yes</option>
              <option value="0" {{ ($filters['is_featured'] ?? '') === '0' ? 'selected' : '' }}>No</option>
            </select>
          </div>
          <div class="form-group col-md-1 mb-2">
            <label class="small mb-1">Condition</label>
            <select name="condition" class="form-control form-control-sm">
              <option value="">All</option>
              <option value="default" {{ ($filters['condition'] ?? '') === 'default' ? 'selected' : '' }}>Default</option>
              <option value="new" {{ ($filters['condition'] ?? '') === 'new' ? 'selected' : '' }}>New</option>
              <option value="hot" {{ ($filters['condition'] ?? '') === 'hot' ? 'selected' : '' }}>Hot</option>
            </select>
          </div>
          <div class="form-group col-md-2 mb-2">
            <label class="small mb-1">Sort</label>
            <select name="sort" class="form-control form-control-sm">
              <option value="sort_order" {{ ($filters['sort'] ?? 'sort_order') === 'sort_order' ? 'selected' : '' }}>Catalog sort order</option>
              <option value="newest" {{ ($filters['sort'] ?? '') === 'newest' ? 'selected' : '' }}>Newest first</option>
              <option value="oldest" {{ ($filters['sort'] ?? '') === 'oldest' ? 'selected' : '' }}>Oldest first</option>
              <option value="title_az" {{ ($filters['sort'] ?? '') === 'title_az' ? 'selected' : '' }}>Title A–Z</option>
              <option value="title_za" {{ ($filters['sort'] ?? '') === 'title_za' ? 'selected' : '' }}>Title Z–A</option>
              <option value="price_high" {{ ($filters['sort'] ?? '') === 'price_high' ? 'selected' : '' }}>Price: high → low</option>
              <option value="price_low" {{ ($filters['sort'] ?? '') === 'price_low' ? 'selected' : '' }}>Price: low → high</option>
              <option value="stock_high" {{ ($filters['sort'] ?? '') === 'stock_high' ? 'selected' : '' }}>Stock: high → low</option>
              <option value="stock_low" {{ ($filters['sort'] ?? '') === 'stock_low' ? 'selected' : '' }}>Stock: low → high</option>
            </select>
          </div>
        </div>
        <div class="form-row align-items-end">
          <div class="form-group col-md-2 mb-2">
            <label class="small mb-1">Brand</label>
            <select name="brand_id" class="form-control form-control-sm">
              <option value="">All brands</option>
              @foreach(($brands ?? []) as $brand)
                <option value="{{ $brand->id }}" {{ (string)($filters['brand_id'] ?? '') === (string)$brand->id ? 'selected' : '' }}>
                  {{ $brand->title }}
                </option>
              @endforeach
            </select>
          </div>
          <div class="form-group col-md-4 mb-2">
            <button type="submit" class="btn btn-primary btn-sm mr-1"><i class="fas fa-filter"></i> Apply</button>
            <a href="{{ route('product.index') }}" class="btn btn-secondary btn-sm">Reset</a>
            <span class="text-muted small ml-2">{{ $products->total() }} product(s)</span>
          </div>
        </div>
      </form>

      <div class="table-responsive">
        @if(count($products)>0)
        <table class="table table-bordered table-sm" id="product-dataTable" width="100%" cellspacing="0">
          <thead>
            <tr>
              <th>ID</th>
              <th>Title</th>
              <th>Category</th>
              <th>Featured</th>
              <th>Sort</th>
              <th>Price</th>
              <th>Discount</th>
              <th>Size</th>
              <th>Condition</th>
              <th>Brand</th>
              <th>Stock</th>
              <th>Photo</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            @foreach($products as $product)
                <tr>
                    <td>{{$product->id}}</td>
                    <td>
                      <strong>{{$product->title}}</strong>
                      @if($product->sku)
                        <br><small class="text-muted">{{ $product->sku }}</small>
                      @endif
                    </td>
                    <td>
                      @if($product->categories && $product->categories->count())
                        {{ $product->categories->pluck('title')->implode(', ') }}
                      @else
                        {{ $product->cat_info->title ?? '' }}
                        <sub>{{ $product->sub_cat_info->title ?? '' }}</sub>
                      @endif
                    </td>
                    <td>{{(($product->is_featured==1)? 'Yes': 'No')}}</td>
                    <td>{{ $product->sort_order ?? '—' }}</td>
                    <td>₹{{ number_format((float)$product->price, 2) }}</td>
                    <td>{{ $product->discount }}% OFF</td>
                    <td>{{$product->size}}</td>
                    <td>{{$product->condition}}</td>
                    <td>{{ $product->brand->title ?? '—' }}</td>
                    <td>
                      @if($product->stock>0)
                      <span class="badge badge-primary">{{$product->stock}}</span>
                      @else
                      <span class="badge badge-danger">{{$product->stock}}</span>
                      @endif
                    </td>
                    <td>
                        @if($product->photo)
                            @php
                              $photo=json_decode($product->photo);
                            @endphp
                            @if(!empty($photo[0]->url))
                              <img src="{{ media_url($photo[0]->url) }}" class="img-fluid zoom" style="max-width:80px" alt="{{ $product->title }}">
                            @endif
                        @else
                            <img src="{{asset('backend/img/thumbnail-default.jpg')}}" class="img-fluid" style="max-width:80px" alt="avatar.png">
                        @endif
                    </td>
                    <td>
                        @if($product->status=='active')
                            <span class="badge badge-success">{{$product->status}}</span>
                        @else
                            <span class="badge badge-warning">{{$product->status}}</span>
                        @endif
                    </td>
                    <td style="white-space:nowrap">
                        <a href="{{route('product.edit',$product->id)}}" class="btn btn-primary btn-sm" style="height:30px; width:30px;border-radius:50%" data-toggle="tooltip" title="edit" data-placement="bottom"><i class="fas fa-edit"></i></a>
                        <a href="{{route('product.copy',$product->id)}}" class="btn btn-info btn-sm" style="height:30px; width:30px;border-radius:50%" data-toggle="tooltip" title="Copy product" data-placement="bottom"><i class="fas fa-copy"></i></a>
                    <form method="POST" action="{{route('product.destroy',[$product->id])}}" class="d-inline">
                      @csrf
                      @method('delete')
                          <button class="btn btn-danger btn-sm dltBtn" data-id={{$product->id}} style="height:30px; width:30px;border-radius:50%" data-toggle="tooltip" data-placement="bottom" title="Delete"><i class="fas fa-trash-alt"></i></button>
                        </form>
                    </td>
                </tr>
            @endforeach
          </tbody>
        </table>
        <span style="float:right">{{$products->links()}}</span>
        @else
          <h6 class="text-center">No products found for these filters.</h6>
        @endif
      </div>
    </div>
</div>
@endsection

@push('styles')
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css" />
  <style>
      .product-filters .form-control-sm { min-height: 31px; }
      .zoom {
        transition: transform .2s;
      }
      .zoom:hover {
        transform: scale(5);
      }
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
