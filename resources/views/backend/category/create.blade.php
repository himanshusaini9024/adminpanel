@extends('backend.layouts.master')

@section('main-content')

<div class="card">
    <h5 class="card-header">Add Category</h5>
    <div class="card-body">
      <form method="post" action="{{route('category.store')}}">
        {{csrf_field()}}
        <div class="form-group">
          <label for="inputTitle" class="col-form-label">Title <span class="text-danger">*</span></label>
          <input id="inputTitle" type="text" name="title" placeholder="Enter title"  value="{{old('title')}}" class="form-control">
          @error('title')
          <span class="text-danger">{{$message}}</span>
          @enderror
        </div>

        <div class="form-group">
          <label for="summary" class="col-form-label">Summary / Page description</label>
          <textarea class="form-control" id="summary" name="summary">{{old('summary')}}</textarea>
          @error('summary')
          <span class="text-danger">{{$message}}</span>
          @enderror
        </div>

        <hr>
        <h6 class="mb-3">SEO (used on storefront collection page)</h6>
        <div class="form-group">
          <label for="meta_title" class="col-form-label">Meta Title</label>
          <input id="meta_title" type="text" name="meta_title" maxlength="255" value="{{ old('meta_title') }}" class="form-control" placeholder="Dhirago Shirts | Buy Online in India">
          @error('meta_title')
          <span class="text-danger">{{$message}}</span>
          @enderror
        </div>
        <div class="form-group">
          <label for="meta_description" class="col-form-label">Meta Description</label>
          <textarea id="meta_description" name="meta_description" maxlength="500" rows="3" class="form-control" placeholder="Shop Dhirago premium men’s shirts online...">{{ old('meta_description') }}</textarea>
          @error('meta_description')
          <span class="text-danger">{{$message}}</span>
          @enderror
        </div>
        <div class="form-group">
          <label for="h1" class="col-form-label">H1</label>
          <input id="h1" type="text" name="h1" maxlength="255" value="{{ old('h1') }}" class="form-control">
          @error('h1')
          <span class="text-danger">{{$message}}</span>
          @enderror
        </div>
        <div class="form-group">
          <label for="h2" class="col-form-label">H2</label>
          <input id="h2" type="text" name="h2" maxlength="255" value="{{ old('h2') }}" class="form-control">
          @error('h2')
          <span class="text-danger">{{$message}}</span>
          @enderror
        </div>

        <hr>
        <h6 class="mb-3">Storefront / Pricing</h6>
        <div class="form-group">
          <label for="sell_at_mrp">
            <input type="hidden" name="sell_at_mrp" value="0">
            <input type="checkbox" name="sell_at_mrp" id="sell_at_mrp" value="1" {{ old('sell_at_mrp') ? 'checked' : '' }}>
            Sell at MRP only (no festive / Black Friday discount for this category)
          </label>
        </div>
        <div class="form-group">
          <label for="show_in_menu">
            <input type="hidden" name="show_in_menu" value="0">
            <input type="checkbox" name="show_in_menu" id="show_in_menu" value="1" {{ old('show_in_menu', '1') ? 'checked' : '' }}>
            Show in website header menu
          </label>
        </div>

        <div class="form-group">
          <label for="is_parent">Is Parent</label><br>
          <input type="checkbox" name='is_parent' id='is_parent' value='1' checked> Yes                        
        </div>
        {{-- {{$parent_cats}} --}}

        <div class="form-group d-none" id='parent_cat_div'>
          <label for="parent_id">Parent Category</label>
          <select name="parent_id" class="form-control">
              <option value="">--Select any category--</option>
              @foreach($parent_cats as $key=>$parent_cat)
                  <option value='{{$parent_cat->id}}'>{{$parent_cat->title}}</option>
              @endforeach
          </select>
        </div>

         <div class="form-group">
                <label for="inputPhoto" class="col-form-label">Desktop Photo <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-btn">
                        <a id="upload_widget" class="btn btn-primary">
                            <i class="fa fa-desktop"></i> Choose Desktop
                        </a>
                    </span>
                    <input id="thumbnail" class="form-control" type="text" name="photo" value="{{old('photo')}}" readonly>
                </div>
                <div id="holder" style="margin-top:15px;max-height:100px;"></div>
                @error('photo')
                <span class="text-danger">{{$message}}</span>
                @enderror
            </div>

         <div class="form-group">
                <label for="inputPhotoMobile" class="col-form-label">Mobile Photo</label>
                <div class="input-group">
                    <span class="input-group-btn">
                        <a id="upload_widget_mobile" class="btn btn-info">
                            <i class="fa fa-mobile"></i> Choose Mobile
                        </a>
                    </span>
                    <input id="thumbnail_mobile" class="form-control" type="text" name="photo_mobile" value="{{old('photo_mobile')}}" readonly>
                </div>
                <div id="holder_mobile" style="margin-top:15px;max-height:100px;"></div>
                @error('photo_mobile')
                <span class="text-danger">{{$message}}</span>
                @enderror
            </div>
        
        <div class="form-group">
          <label for="status" class="col-form-label">Status <span class="text-danger">*</span></label>
          <select name="status" class="form-control">
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
          </select>
          @error('status')
          <span class="text-danger">{{$message}}</span>
          @enderror
        </div>
        <div class="form-group mb-3">
          <button type="reset" class="btn btn-warning">Reset</button>
           <button class="btn btn-success" type="submit">Submit</button>
        </div>
      </form>
    </div>
</div>

@endsection

@push('styles')
<link rel="stylesheet" href="{{asset('backend/summernote/summernote.min.css')}}">
@endpush
@push('scripts')
<script src="/vendor/laravel-filemanager/js/stand-alone-button.js"></script>
<script src="{{asset('backend/summernote/summernote.min.js')}}"></script>
<script>
    $(document).ready(function() {
      $('#summary').summernote({
        placeholder: "Write short description.....",
          tabsize: 2,
          height: 120
      });
    });

    initS3SingleUpload({
        buttonId: 'upload_widget',
        inputId: 'thumbnail',
        holderId: 'holder',
        namePrefix: 'desk',
        folderBase: function () {
            const titleInput = document.getElementById('inputTitle') || document.querySelector('[name="title"]');
            const title = titleInput ? titleInput.value.trim() : 'category';
            const slug = (title || 'category').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '') || 'category';
            return 'ecommerce/categories/' + slug + '/images';
        },
        fallback: 'category',
        multiple: false
    });

    initS3SingleUpload({
        buttonId: 'upload_widget_mobile',
        inputId: 'thumbnail_mobile',
        holderId: 'holder_mobile',
        namePrefix: 'mob',
        folderBase: function () {
            const titleInput = document.getElementById('inputTitle') || document.querySelector('[name="title"]');
            const title = titleInput ? titleInput.value.trim() : 'category';
            const slug = (title || 'category').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '') || 'category';
            return 'ecommerce/categories/' + slug + '/images';
        },
        fallback: 'category',
        multiple: false
    });
</script>

<script>
  $('#is_parent').change(function(){
    var is_checked=$('#is_parent').prop('checked');
    if(is_checked){
      $('#parent_cat_div').addClass('d-none');
      $('#parent_cat_div').val('');
    }
    else{
      $('#parent_cat_div').removeClass('d-none');
    }
  })
</script>
@endpush