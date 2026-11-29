@extends('backend.layouts.master')

@section('main-content')

<div class="card">
    <h5 class="card-header">Edit Category</h5>
    <div class="card-body">
      <form method="post" action="{{route('category.update',$category->id)}}">
        @csrf 
        @method('PATCH')
        <div class="form-group">
          <label for="inputTitle" class="col-form-label">Title <span class="text-danger">*</span></label>
          <input id="inputTitle" type="text" name="title" placeholder="Enter title"  value="{{$category->title}}" class="form-control">
          @error('title')
          <span class="text-danger">{{$message}}</span>
          @enderror
        </div>

        <div class="form-group">
          <label for="summary" class="col-form-label">Summary / Page description</label>
          <textarea class="form-control" id="summary" name="summary">{{$category->summary}}</textarea>
          @error('summary')
          <span class="text-danger">{{$message}}</span>
          @enderror
        </div>

        <hr>
        <h6 class="mb-3">SEO (used on storefront collection page)</h6>
        <div class="form-group">
          <label for="meta_title" class="col-form-label">Meta Title</label>
          <input id="meta_title" type="text" name="meta_title" maxlength="255" value="{{ old('meta_title', $category->meta_title) }}" class="form-control" placeholder="Dhirago Shirts | Buy Online in India">
          @error('meta_title')
          <span class="text-danger">{{$message}}</span>
          @enderror
        </div>
        <div class="form-group">
          <label for="meta_description" class="col-form-label">Meta Description</label>
          <textarea id="meta_description" name="meta_description" maxlength="500" rows="3" class="form-control" placeholder="Shop Dhirago premium men’s shirts online...">{{ old('meta_description', $category->meta_description) }}</textarea>
          @error('meta_description')
          <span class="text-danger">{{$message}}</span>
          @enderror
        </div>
        <div class="form-group">
          <label for="h1" class="col-form-label">H1</label>
          <input id="h1" type="text" name="h1" maxlength="255" value="{{ old('h1', $category->h1) }}" class="form-control" placeholder="Dhirago Shirts Collection">
          @error('h1')
          <span class="text-danger">{{$message}}</span>
          @enderror
        </div>
        <div class="form-group">
          <label for="h2" class="col-form-label">H2</label>
          <input id="h2" type="text" name="h2" maxlength="255" value="{{ old('h2', $category->h2) }}" class="form-control" placeholder="Buy premium shirts online in India">
          @error('h2')
          <span class="text-danger">{{$message}}</span>
          @enderror
        </div>

        <hr>
        <h6 class="mb-3">Storefront / Pricing</h6>
        <div class="form-group">
          <label for="sell_at_mrp">
            <input type="hidden" name="sell_at_mrp" value="0">
            <input type="checkbox" name="sell_at_mrp" id="sell_at_mrp" value="1" {{ old('sell_at_mrp', $category->sell_at_mrp) ? 'checked' : '' }}>
            Sell at MRP only (no festive / Black Friday discount for this category)
          </label>
        </div>
        <div class="form-group">
          <label for="show_in_menu">
            <input type="hidden" name="show_in_menu" value="0">
            <input type="checkbox" name="show_in_menu" id="show_in_menu" value="1" {{ old('show_in_menu', $category->show_in_menu ?? true) ? 'checked' : '' }}>
            Show in website header menu
          </label>
        </div>

        <div class="form-group">
          <label for="is_parent">Is Parent</label><br>
          <input type="checkbox" name='is_parent' id='is_parent' value='{{$category->is_parent}}' {{(($category->is_parent==1)? 'checked' : '')}}> Yes                        
        </div>
        {{-- {{$parent_cats}} --}}
        {{-- {{$category}} --}}

      <div class="form-group {{(($category->is_parent==1) ? 'd-none' : '')}}" id='parent_cat_div'>
          <label for="parent_id">Parent Category</label>
          <select name="parent_id" class="form-control">
              <option value="">--Select any category--</option>
              @foreach($parent_cats as $key=>$parent_cat)
              
                  <option value='{{$parent_cat->id}}' {{(($parent_cat->id==$category->parent_id) ? 'selected' : '')}}>{{$parent_cat->title}}</option>
              @endforeach
          </select>
        </div>

    


         <div class="form-group">
        <label for="inputPhoto" class="col-form-label">Desktop Photo <span class="text-danger">*</span></label>
        <div class="input-group">
          <span class="input-group-btn">
            <button type="button" id="upload_widget" class="btn btn-primary">
              <i class="fa fa-desktop"></i> Choose Desktop
            </button>
          </span>
          <input id="thumbnail" class="form-control" type="text" name="photo" value="{{$category->photo}}">
        </div>
        <div id="holder" style="margin-top:15px;">
          @if($category->photo)
            <img src="{{ media_url($category->photo) }}" style="max-height:100px;">
          @endif
        </div>
        @error('photo')
        <span class="text-danger">{{$message}}</span>
        @enderror
      </div>

         <div class="form-group">
        <label for="inputPhotoMobile" class="col-form-label">Mobile Photo</label>
        <div class="input-group">
          <span class="input-group-btn">
            <button type="button" id="upload_widget_mobile" class="btn btn-info">
              <i class="fa fa-mobile"></i> Choose Mobile
            </button>
          </span>
          <input id="thumbnail_mobile" class="form-control" type="text" name="photo_mobile" value="{{$category->photo_mobile}}">
        </div>
        <div id="holder_mobile" style="margin-top:15px;">
          @if($category->photo_mobile)
            <img src="{{ media_url($category->photo_mobile) }}" style="max-height:100px;">
          @endif
        </div>
        @error('photo_mobile')
        <span class="text-danger">{{$message}}</span>
        @enderror
      </div>
        
        <div class="form-group">
          <label for="status" class="col-form-label">Status <span class="text-danger">*</span></label>
          <select name="status" class="form-control">
              <option value="active" {{(($category->status=='active')? 'selected' : '')}}>Active</option>
              <option value="inactive" {{(($category->status=='inactive')? 'selected' : '')}}>Inactive</option>
          </select>
          @error('status')
          <span class="text-danger">{{$message}}</span>
          @enderror
        </div>
        <div class="form-group mb-3">
           <button class="btn btn-success" type="submit">Update</button>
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
        height: 150
    });
    });

    initS3SingleUpload({
        buttonId: 'upload_widget',
        inputId: 'thumbnail',
        holderId: 'holder',
        namePrefix: 'desk',
        folderBase: function () {
            const current = document.getElementById('thumbnail') ? document.getElementById('thumbnail').value : '';
            if (current && typeof folderFromImagePath === 'function') {
                const existing = folderFromImagePath(current);
                if (existing) return existing;
            }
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
            const current = document.getElementById('thumbnail_mobile') ? document.getElementById('thumbnail_mobile').value : '';
            if (current && typeof folderFromImagePath === 'function') {
                const existing = folderFromImagePath(current);
                if (existing) return existing;
            }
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