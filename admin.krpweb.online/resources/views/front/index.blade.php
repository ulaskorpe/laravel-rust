@extends('front.main_template')

@section('content')
<div class="container">
    <div class="page-banner home-banner">
      <div class="row align-items-center flex-wrap-reverse h-100">
        <div class="col-md-6 py-5 wow fadeInLeft">
          <h1 class="mb-4">{{ $home->title }}</h1>
          @if($home->second_title)
          <h2 class="mb-4">{{ $home->second_title }}</h2>
          @endif
          @if($home->third_title)
          <h3 class="mb-4">{{ $home->third_title }}</h3>
          @endif
          <p class="text-lg text-grey mb-5">{{ $home->prologue }}</p>
          <a href="#" class="btn btn-primary btn-split">{{__('front.check_demo')}} 
            <div class="fab"><span class="mai-thumbs-up"></span></div></a>
        </div>
        <div class="col-md-6 py-5 wow zoomIn">
          <div class="img-fluid text-center">
            <img src="{{ url('post_images/'.$home->image) }}" alt="">
          </div>
        </div>
      </div>
      <a href="#about" class="btn-scroll" data-role="smoothscroll"><span class="mai-arrow-down"></span></a>
    </div>
  </div>

<div class="page-section">
    <div class="container">
      <div class="row">
        @foreach($services as $service)
        <div class="col-lg-4">
          <div class="card-service wow fadeInUp">
            <div class="header">
              <img src="{{ url('post_images/'.$service->third_image) }}" alt="" style="width: 100%; height: 200px; object-fit: cover;">
            </div>
            <div class="body">
              <h5 class="text-secondary">{{ $service->title }}</h5>
              <p style="min-height: 200px">{{ $service->prologue }}</p>
              <a href="{{ route('post-detail',['slug'=>Str::slug($service->title),'id'=>$service->id]) }}" class="btn btn-primary">
                
                {{__('front.read_more')}}</a>
            </div>
          </div>
        </div>
        @endforeach
      </div>
    </div> <!-- .container -->
  </div> <!-- .page-section -->

  <div class="page-section" id="about">
    <div class="container">
      <div class="row align-items-center">
         
        <div class="col-lg-6 py-3 wow fadeInUp vertical-align-top">
          <span class="subhead">{{__('front.about_us')}}</span>
          <h2 class="title-section">{{$about_us->title}}</h2>
          <div class="divider"></div>

          <p>{{$about_us->prologue}}</p>
          <a href="{{route('about-us')}}" class="btn btn-primary mt-3">{{ __('front.read_more') }}</a>
        </div>
        <div class="col-lg-6 py-3 wow fadeInRight">
          <div class="img-fluid py-3 text-center vertical-align-top">
            <img src="{{ url('post_images/'.$about_us->image) }}" alt="" style="width: 100%;max-height: 300px; object-fit: cover;">
          </div>
        </div>
      </div>
    </div> <!-- .container -->
  </div> <!-- .page-section -->

  <div class="page-section bg-light">
    <div class="container">
      <div class="text-center wow fadeInUp">
        <div class="subhead">{{ __('front.choose_template') }}</div>
        <h2 class="title-section">{{__('front.our_templates')}}</h2>
        <div class="divider mx-auto"></div>
      </div>

        <div class="row">
            @foreach($templates as $template)
          <div class="col-sm-6 col-lg-4 col-xl-3 py-3 wow zoomIn">
            <div class="features">
              <div  >
                
               <img src="{{ url('post_images/'.$template->image) }}" alt="" style="width: 100%; height: auto; ">
              </div>
              
              <h5 style="font-size: 18px; font-weight: bold;margin-top: 10px;">{{$template->title}}</h5>
              <p>{{ $template->prologue }}</p>
              <p>
                <a href="{{ route('template-detail',['slug'=>Str::slug($template->title),'id'=>$template->id]) }}" class="btn btn-primary">
                    {{__('front.view')}}
                </a>
              </p>
            </div>
          </div>
          @endforeach
        </div>

    </div> <!-- .container -->
  </div> <!-- .page-section -->

  <div class="page-section banner-seo-check">
    <div class="wrap bg-image" style="background-image: url({{ url('front_assets/img/bg_pattern.svg') }});">
      <div class="container text-center">
        <div class="row justify-content-center wow fadeInUp">
          <div class="col-lg-8">
            <h2 class="mb-4">{{__('front.get_in_touch')}}</h2>
            <form id="index_contact_form" action="#">
              @csrf
              <div class="row">
                <div class="col-md-4 mb-3 mb-md-0">
                  <input type="text" class="form-control" id="name_surname" name="name_surname" placeholder="{{__('front.name_surname')}} *" required>
                </div>
                <div class="col-md-4 mb-3 mb-md-0">
                  <input type="email" class="form-control" id="email" name="email" placeholder="{{__('front.email')}} *" required>
                </div>
                <div class="col-md-4">
                  <input type="text" class="form-control" id="domain_name" name="domain_name" placeholder="{{__('front.domain_name')}}">
                </div>
              </div>
              <div class="row mt-3">
                <div class="col-12">
                  <textarea name="message" id="message" rows="3" class="form-control" placeholder="{{__('front.write_your_message')}}" required></textarea>
                </div>
              </div>
              <div class="row mt-3">
                <div class="col-12">
                  <button type="submit" id="submit_button_index_contact" class="btn btn-success">
                    <span id="submit_text_index_contact">{{__('front.send_message')}}</span>
                    <span id="submit_loading_index_contact" style="display: none;">
                      <i class="icon-spinner icon-spin"></i> {{__('front.sending')}}...
                    </span>
                  </button>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div> <!-- .container -->
    </div> <!-- .wrap -->
  </div> <!-- .page-section -->

  @include('front.partials.packages',['packages'=>$packages])

  <!-- Banner info -->
  <div class="page-section banner-info">
    <div class="wrap bg-image" style="background-image: url({{ url('front_assets/img/bg_pattern.svg') }});">
      <div class="container">
        <div class="row align-items-center">
          <div class="col-lg-6 py-3 pr-lg-5 wow fadeInUp">
            <h2 class="title-section">{{ $seo->title }}</h2>
            <div class="divider"></div>
            <p>
             {{$seo->prologue}}
              </p>
            
            <ul class="theme-list theme-list-light text-white">
              <li>
                <div class="h5">{{ $seo->second_title }}</div>
                <p>{{ $seo->content }}</p>
              </li>
              <li>
                <div class="h5">{{ $seo->third_title }}</div>
                <p>{{ $seo->content_2 }}</p>
              </li>
            </ul>
          </div>
          <div class="col-lg-6 py-3 wow fadeInRight">
            <div class="img-fluid text-center">
              <img src="{{ url('post_images/'.$seo->image) }}" alt="{{ $seo->title }}" style="width: 100%; max-height: 300px; object-fit: cover;">
            </div>
          </div>
        </div>
      </div>
    </div> <!-- .wrap -->
  </div> <!-- .page-section -->

  <!-- Blog -->
  <div class="page-section">
    <div class="container">
      <div class="text-center wow fadeInUp">
        <div class="subhead">{{__('front.blogs')}}</div>
        <h2 class="title-section">{{__('front.read_latest_news')}}</h2>
        <div class="divider mx-auto"></div>
      </div>

      <div class="row mt-5">
        @foreach($blogs as $blog)
        <div class="col-lg-4 py-3 wow fadeInUp">
          <div class="card-blog">
            <div class="header">
              <div class="post-thumb">
                <img src="{{ url('post_images/'.$blog->image) }}" alt="{{ $blog->title }}" style="width: 100%; height: auto;">
              </div>
            </div>
            <div class="body">
              <h5 class="post-title"><a href="{{route('blog-detail',['slug'=>Str::slug($blog->title),'id'=>$blog->id])}}">{{ $blog->title }}</a></h5>
              <div class="post-date">{{ $blog->created_at->format('d.m.Y') }}</div>
              <a href="{{ route('blog-detail', ['slug' => Str::slug($blog->title), 'id' => $blog->id]) }}" class="btn btn-primary btn-sm">
                {{ __('front.read_more') }}
              </a>
            </div>
          </div>
        </div>
        @endforeach

  
 
      </div>
    </div>
  </div>

@push('scripts')
<script src="{{ url('assets/js/sweetalert2@11.js') }}" type="text/javascript"></script>
<script src="{{ url('assets/js/saveV3.js') }}" type="text/javascript"></script>
<script>
(function() {
    'use strict';
    
    function initIndexContactForm() {
        if (typeof jQuery === 'undefined' || typeof save === 'undefined') {
            setTimeout(initIndexContactForm, 100);
            return;
        }
        
        var $ = jQuery;
        
        function indexContactFormSubmit(event) {
            event.preventDefault();
            
            // Hata sınıflarını temizle
            $('#name_surname').removeClass('border-danger');
            $('#email').removeClass('border-danger');
            $('#message').removeClass('border-danger');
            
            const nameSurname = $('#name_surname').val().trim();
            const email = $('#email').val().trim();
            const message = $('#message').val().trim();
            const domainName = $('#domain_name').val().trim();
            
            // Validasyon kontrolleri
            if (nameSurname === '') {
                $('#name_surname').focus();
                $('#name_surname').addClass('border-danger');
                Swal.fire({
                    icon: 'error',
                    title: 'Hata!',
                    text: '{{__('front.name_surname')}} alanı zorunludur.'
                });
                return false;
            }
            
            if (email === '') {
                $('#email').focus();
                $('#email').addClass('border-danger');
                Swal.fire({
                    icon: 'error',
                    title: 'Hata!',
                    text: '{{__('front.email')}} alanı zorunludur.'
                });
                return false;
            }
            
            if (message === '') {
                $('#message').focus();
                $('#message').addClass('border-danger');
                Swal.fire({
                    icon: 'error',
                    title: 'Hata!',
                    text: '{{__('front.message')}} alanı zorunludur.'
                });
                return false;
            }
            
            // Domain name varsa mesaja ekle
            let finalMessage = message;
            if (domainName !== '') {
                finalMessage = message + '\n\n' + '{{__('front.selected_domain')}}: ' + domainName;
            }
            
            // Form verilerini hazırla
            const formData = new FormData(document.getElementById('index_contact_form'));
            formData.set('message', finalMessage);
            
            // saveV3.js ile kaydet
            save(formData, '{{ route('contact_post') }}', 'message_form_index_contact', 'submit_button_index_contact', '').then(function() {
                // Form başarıyla gönderildikten sonra resetle
                $('#index_contact_form')[0].reset();
            });
            
            return false;
        }
        
        // Form submit event listener
        $('#index_contact_form').on('submit', indexContactFormSubmit);
    }
    
    // DOM hazır olduğunda veya jQuery yüklendiğinde çalıştır
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initIndexContactForm);
    } else {
        initIndexContactForm();
    }
})();
</script>
@endpush

@endsection