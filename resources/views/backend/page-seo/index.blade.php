@extends('backend.layouts.master')

@section('main-content')
<div class="card shadow mb-4">
  <div class="row">
    <div class="col-md-12">
      @include('backend.layouts.notification')
    </div>
  </div>
  <div class="card-header py-3">
    <h6 class="m-0 font-weight-bold text-primary">Page SEO</h6>
    <p class="mb-0 text-muted small mt-1">Update meta title &amp; description for About, Handwork, Timeless and other storefront pages.</p>
  </div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-bordered table-sm">
        <thead>
          <tr>
            <th>Page</th>
            <th>Path</th>
            <th>Meta Title</th>
            <th>Meta Description</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          @foreach($pages as $page)
            <tr>
              <td><strong>{{ $page->label }}</strong><br><small class="text-muted">{{ $page->page_key }}</small></td>
              <td><code>{{ $page->path }}</code></td>
              <td>{{ \Illuminate\Support\Str::limit($page->meta_title, 60) }}</td>
              <td>{{ \Illuminate\Support\Str::limit($page->meta_description, 80) }}</td>
              <td>
                <a href="{{ route('page-seo.edit', $page->id) }}" class="btn btn-primary btn-sm">
                  <i class="fas fa-edit"></i> Edit
                </a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection
