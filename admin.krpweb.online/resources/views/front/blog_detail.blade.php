@extends('front.main_template')

@section('content')
  <div class="page-section pt-5">
    <div class="container">
      <nav aria-label="Breadcrumb">
        <ul class="breadcrumb p-0 mb-0 bg-transparent">
          <li class="breadcrumb-item"><a href="{{ route('index') }}">{{ __('front.homepage') }}</a></li>
          <li class="breadcrumb-item"><a href="{{ route('blogs') }}">{{ __('front.blogs') }}</a></li>
          <li class="breadcrumb-item active">{{ $post->title }}</li>
        </ul>
      </nav>
      
      <div class="row">
        <div class="col-lg-8">
          <div class="blog-single-wrap">
            <div>
              <div class="post-thumb mt-4">
                <img src="{{ url('post_images/'.$post->image) }}" alt="{{ $post->title }}" style="width: 100%; height: auto;">
              </div>
              <div class="meta-header">
                <div class="post-author">
                </div>
                <div class="post-sharer">
                </div>
              </div>
            </div>
            
            @if(!empty($post->second_title))
            <h2 class="post-subtitle mt-4">{{ $post->second_title }}</h2>
            @endif
            
            <h1 class="post-title">{{ $post->title }}</h1>
            
            <div class="post-meta">
              <div class="post-date">
                <span class="icon">
                  <span class="mai-time-outline"></span>
                </span> <a href="#">{{ $post->created_at->format('d.m.Y') }}</a>
              </div>
              @php
                $postKeywords = $post->relationLoaded('keywords') ? $post->getRelation('keywords') : collect();
              @endphp
              @if($postKeywords->count() > 0)
              <div class="post-comment-count ml-2">
                <span class="icon">
                  <span class="mai-chatbubbles-outline"></span>
                </span> 
                @foreach($postKeywords as $keyword)
                  <a href="{{ route('blogs', ['key' => $keyword->slug]) }}" class="tag-cloud-link">{{ $keyword->name }}</a>
                @endforeach
              </div>
              @endif
            </div>
            
            @if(!empty($post->prologue))
            <div class="post-prologue mt-3">
              <p class="lead">{{ $post->prologue }}</p>
            </div>
            @endif
            
            <div class="post-content">
              {!! $post->content !!}
            </div>
            
            @if(!empty($post->second_image))
            <div class="post-thumb mt-4">
              <img src="{{ url('post_images/'.$post->second_image) }}" alt="{{ $post->title }}" style="width: 100%; height: auto;">
            </div>
            @endif
            
            @if(!empty($post->third_image))
            <div class="post-thumb mt-4">
              <img src="{{ url('post_images/'.$post->third_image) }}" alt="{{ $post->title }}" style="width: 100%; height: auto;">
            </div>
            @endif
            
            @if(!empty($post->content_2))
            <div class="post-content mt-4">
              {!! $post->content_2 !!}
            </div>
            @endif
            
            @if(!empty($post->youtube_video))
            <div class="mt-4">
              <button type="button" class="btn btn-primary btn-lg" data-toggle="modal" data-target="#youtubeModal">
                <i class="mai-play-circle"></i> {{ __('front.watch_video') }}
              </button>
            </div>
            @endif
          </div>

        </div>
        <div class="col-lg-4">
          <div class="widget">
            <!-- Widget recent blogs -->
            @if($similarBlogs->count() > 0)
            <div class="widget-box">
              <h4 class="widget-title">{{__('front.similar_blogs')}}</h4>
              <div class="divider"></div>

              @foreach($similarBlogs as $similarBlog)
              <div class="blog-item">
                  <a class="post-thumb" href="{{ route('blog-detail', ['slug' => Str::slug($similarBlog->title), 'id' => $similarBlog->id]) }}">
                    <img src="{{ url('post_images/'.$similarBlog->image) }}" alt="{{ $similarBlog->title }}">
                  </a>
                  <div class="content">
                    <h6 class="post-title"><a href="{{ route('blog-detail', ['slug' => Str::slug($similarBlog->title), 'id' => $similarBlog->id]) }}">{{ $similarBlog->title }}</a></h6>
                    <div class="meta">
                      <a href="#"><span class="mai-calendar"></span> {{ $similarBlog->created_at->format('d.m.Y') }}</a>
                    </div>
                  </div>
              </div>
              @endforeach

            </div>
            @endif

            <!-- Widget Tag Cloud -->
            @if($postKeywords->count() > 0)
            <div class="widget-box">
              <h4 class="widget-title">{{__('front.tags')}}</h4>
              <div class="divider"></div>

              <div class="tag-clouds">
                @foreach($postKeywords as $keyword)
                  <a href="{{ route('blogs', ['key' => $keyword->slug]) }}" class="tag-cloud-link">{{ $keyword->name }}</a>
                @endforeach
              </div>
            </div>
            @endif

          </div>
        </div>
      </div>

    </div>
  </div>

  <!-- YouTube Video Modal -->
  @if(!empty($post->youtube_video))
  <div class="modal fade" id="youtubeModal" tabindex="-1" role="dialog" aria-labelledby="youtubeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="youtubeModalLabel">{{ $post->title }}</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <div class="embed-responsive embed-responsive-16by9">
            @php
              // YouTube URL'den video ID'yi çıkar
              $youtubeUrl = $post->youtube_video;
              $videoId = '';
              
              // Farklı YouTube URL formatlarını kontrol et
              if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $youtubeUrl, $matches)) {
                $videoId = $matches[1];
              } else {
                // Eğer sadece ID varsa direkt kullan
                $videoId = $youtubeUrl;
              }
              
              $embedUrl = 'https://www.youtube.com/embed/' . $videoId;
            @endphp
            <iframe class="embed-responsive-item" src="{{ $embedUrl }}" allowfullscreen></iframe>
          </div>
        </div>
      </div>
    </div>
  </div>
  @endif
@endsection

@push('scripts')
<script>
// Modal kapandığında videoyu durdur
$('#youtubeModal').on('hidden.bs.modal', function () {
    var iframe = $(this).find('iframe');
    iframe.attr('src', iframe.attr('src')); // Video'yu yeniden yükleyerek durdur
});
</script>
@endpush
