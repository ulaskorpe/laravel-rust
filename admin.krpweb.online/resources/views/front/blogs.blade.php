@extends('front.main_template')

@section('content')
  <div class="page-section pt-5">
    <div class="container">
      <nav aria-label="Breadcrumb">
        <ul class="breadcrumb p-0 mb-0 bg-transparent">
          <li class="breadcrumb-item"><a href="{{ route('index') }}">{{__('front.homepage')}}</a></li>
          <li class="breadcrumb-item active">{{ __('front.blogs') }}</li>
        </ul>
      </nav>
      
      <div class="row">
        <div class="col-lg-8">
          <div class="text-center wow fadeInUp mb-5">
            <h2 class="title-section">{{ __('front.blogs') }}</h2>
            <div class="divider mx-auto"></div>
          </div>

          <div class="row">
            @forelse($blogs as $blog)
              <div class="col-md-6 py-3 wow zoomIn">
                <div class="blog-item">
                 
                  <div class="content">
                    <a class="  d-block mb-3" href="{{ route('blog-detail', ['slug' => Str::slug($blog->title), 'id' => $blog->id]) }}">
                      <img src="{{ url('post_images/'.$blog->image) }}" alt="{{ $blog->title }}" style="width: 100%; height: auto; display: block;">
                    </a>
                    <h5 class="post-title">
                      <a href="{{ route('blog-detail', ['slug' => Str::slug($blog->title), 'id' => $blog->id]) }}">{{ $blog->title }}</a>
                    </h5>
                    <div class="meta mb-2">
                      <a href="#"><span class="mai-calendar"></span> {{ $blog->created_at->format('d.m.Y') }}</a>
                    </div>
                    @if(!empty($blog->prologue))
                    <p class="mb-3">{{ Str::limit($blog->prologue, 150) }}</p>
                    @endif
                    <a href="{{ route('blog-detail', ['slug' => Str::slug($blog->title), 'id' => $blog->id]) }}" class="btn btn-primary btn-sm">
                      {{ __('front.read_more') }}
                    </a>
                  </div>
                </div>
              </div>
            @empty
              <div class="col-12">
                <div class="alert alert-info text-center">
                  <p>{{__('front.no_blogs_found')}}</p>
                </div>
              </div>
            @endforelse
          </div>

          <!-- Pagination -->
          @if($blogs->hasPages())
          <div class="row mt-5">
            <div class="col-12">
              <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center">
                  {{-- Previous Page Link --}}
                  @if ($blogs->onFirstPage())
                    <li class="page-item disabled">
                      <span class="page-link">{{__('front.previous')}}</span>
                    </li>
                  @else
                    <li class="page-item">
                      <a class="page-link" href="{{ $blogs->previousPageUrl() }}" rel="prev">{{__('front.previous')}}</a>
                    </li>
                  @endif

                  {{-- Pagination Elements --}}
                  @foreach ($blogs->getUrlRange(1, $blogs->lastPage()) as $page => $url)
                    @if ($page == $blogs->currentPage())
                      <li class="page-item active">
                        <span class="page-link">{{ $page }}</span>
                      </li>
                    @else
                      <li class="page-item">
                        <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                      </li>
                    @endif
                  @endforeach

                  {{-- Next Page Link --}}
                  @if ($blogs->hasMorePages())
                    <li class="page-item">
                      <a class="page-link" href="{{ $blogs->nextPageUrl() }}" rel="next">{{__('front.next')}}</a>
                    </li>
                  @else
                    <li class="page-item disabled">
                      <span class="page-link">{{__('front.next')}}</span>
                    </li>
                  @endif
                </ul>
              </nav>
            </div>
          </div>
          @endif

        </div>
        <div class="col-lg-4">
          <div class="widget">
            <!-- Widget Tag Cloud -->
            @if($allKeywords->count() > 0)
            <div class="widget-box">
              <h4 class="widget-title">{{__('front.tags')}}</h4>
              <div class="divider"></div>

              <div class="tag-clouds">
                @foreach($allKeywords as $keyword)
                  <a href="{{ route('blogs', ['key' => $keyword->slug]) }}" class="tag-cloud-link {{ request('key') == $keyword->slug ? 'active' : '' }}">{{ $keyword->name }}</a>
                @endforeach
              </div>
            </div>
            @endif

            <!-- Clear Filter -->
            @if($searchKey)
            <div class="widget-box mt-3">
              <a href="{{ route('blogs') }}" class="btn btn-secondary btn-block">{{__('front.clear_filter')}}</a>
            </div>
            @endif
          </div>
        </div>
      </div>

    </div>
  </div>
@endsection
