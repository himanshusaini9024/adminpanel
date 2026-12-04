@extends('backend.layouts.master')

@section('main-content')
<div class="card shadow mb-4">
  <div class="row">
    <div class="col-md-12">
      @include('backend.layouts.notification')
    </div>
  </div>
  <div class="card-header py-3">
    <h6 class="m-0 font-weight-bold text-primary">Edit SEO — {{ $page->label }}</h6>
    <p class="mb-0 text-muted small mt-1">Path: <code>{{ $page->path }}</code> · Key: <code>{{ $page->page_key }}</code></p>
  </div>
  <div class="card-body">
    <form method="post" action="{{ route('page-seo.update', $page->id) }}">
      @csrf
      @method('PUT')

      <div class="form-group">
        <label for="meta_title">Meta Title <span class="text-muted">(max 255)</span></label>
        <input type="text" name="meta_title" id="meta_title" maxlength="255"
               class="form-control" value="{{ old('meta_title', $page->meta_title) }}">
        @error('meta_title')<span class="text-danger">{{ $message }}</span>@enderror
      </div>

      <div class="form-group">
        <label for="meta_description">Meta Description <span class="text-muted">(max 500)</span></label>
        <textarea name="meta_description" id="meta_description" rows="4" maxlength="500"
                  class="form-control">{{ old('meta_description', $page->meta_description) }}</textarea>
        @error('meta_description')<span class="text-danger">{{ $message }}</span>@enderror
        <small class="text-muted">Aim for ~150–160 characters for Google snippets.</small>
      </div>

      <hr>
      <h6 class="mb-3">Crawl / on-page SEO (optional)</h6>

      <div class="form-group">
        <label for="h1">H1</label>
        <input type="text" name="h1" id="h1" maxlength="255"
               class="form-control" value="{{ old('h1', $page->h1) }}">
        @error('h1')<span class="text-danger">{{ $message }}</span>@enderror
      </div>

      <div class="form-group">
        <label for="h2">H2</label>
        <input type="text" name="h2" id="h2" maxlength="255"
               class="form-control" value="{{ old('h2', $page->h2) }}">
        @error('h2')<span class="text-danger">{{ $message }}</span>@enderror
      </div>

      <div class="form-group">
        <label for="crawl_description">Crawl description</label>
        <textarea name="crawl_description" id="crawl_description" rows="4" maxlength="2000"
                  class="form-control">{{ old('crawl_description', $page->crawl_description) }}</textarea>
        @error('crawl_description')<span class="text-danger">{{ $message }}</span>@enderror
      </div>

      <div class="form-group mb-0">
        <button type="submit" class="btn btn-success">Save SEO</button>
        <a href="{{ route('page-seo.index') }}" class="btn btn-secondary">Back</a>
      </div>
    </form>
  </div>
</div>
@endsection
