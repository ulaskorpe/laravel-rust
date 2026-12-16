@extends('front.main_template')

@section('content')
  <div class="page-section pt-5">
    <div class="container">
      <nav aria-label="Breadcrumb">
        <ul class="breadcrumb p-0 mb-0 bg-transparent">
          <li class="breadcrumb-item"><a href="{{ route('index') }}">{{__('front.homepage')}}</a></li>
          <li class="breadcrumb-item active">{{ __('front.services') }}</li>
        </ul>
      </nav>
      
      <div class="text-center wow fadeInUp mb-5">
        <h2 class="title-section">{{ __('front.our_services') }}</h2>
        <div class="divider mx-auto"></div>
      </div>

      <div class="row">
        @forelse($services as $service)
          <div class="col-sm-6 col-lg-4 col-xl-3 py-3 wow zoomIn">
            <div class="features">
              <div>
                <img src="{{ url('post_images/'.$service->image) }}" alt="{{ $service->title }}" style="width: 100%; height: auto;">
              </div>
              
              <h5 style="font-size: 18px; font-weight: bold; margin-top: 10px;">{{ $service->title }}</h5>
              <p>{{ $service->prologue }}</p>
              <p>
                <a href="{{ route('service-detail', ['slug' => Str::slug($service->title), 'id' => $service->id]) }}" class="btn btn-primary">
                  {{ __('front.view') }}
                </a>
              </p>
            </div>
          </div>
        @empty
          <div class="col-12">
            <div class="alert alert-info text-center">
              <p>{{__('front.no_services_found')}}</p>
            </div>
          </div>
        @endforelse
      </div>

      <!-- Pagination -->
      @if($services->hasPages())
      <div class="row mt-5">
        <div class="col-12">
          <nav aria-label="Page navigation">
            <ul class="pagination justify-content-center">
              {{-- Previous Page Link --}}
              @if ($services->onFirstPage())
                <li class="page-item disabled">
                  <span class="page-link">{{__('front.previous')}}</span>
                </li>
              @else
                <li class="page-item">
                  <a class="page-link" href="{{ $services->previousPageUrl() }}" rel="prev">{{__('front.previous')}}</a>
                </li>
              @endif

              {{-- Pagination Elements --}}
              @foreach ($services->getUrlRange(1, $services->lastPage()) as $page => $url)
                @if ($page == $services->currentPage())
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
              @if ($services->hasMorePages())
                <li class="page-item">
                  <a class="page-link" href="{{ $services->nextPageUrl() }}" rel="next">{{__('front.next')}}</a>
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
  </div>
@endsection

