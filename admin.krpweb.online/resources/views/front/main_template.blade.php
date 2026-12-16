<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <meta http-equiv="X-UA-Compatible" content="ie=edge">

  <meta name="copyright" content="KRPWEB.online">

  <title>{{$info->title ?? 'KRPWEB.online'}}</title>

  
  <meta name="description" content="{{ $description ?? $info->description}}">
  

  
  <meta name="keywords" content="{{ $keywords ?? $info->keywords}}">
  

  <link rel="stylesheet" href="{{ url('front_assets/css/maicons.css') }}">

  <link rel="stylesheet" href="{{ url('front_assets/css/bootstrap.css') }}">

  <link rel="stylesheet" href="{{ url('front_assets/vendor/animate/animate.css') }}">

  <link rel="stylesheet" href="{{ url('front_assets/css/theme.css') }}">

  <style>
    :root {
      --primary: #1e3a8a;
      --bs-primary: #1e3a8a;
    }
    
    .btn-primary {
      background-color: #1e3a8a !important;
      border-color: #1e3a8a !important;
      color: #fff !important;
    }
    
    .btn-primary:hover,
    .btn-primary:focus,
    .btn-primary:active,
    .btn-primary.active {
      background-color: #1e40af !important;
      border-color: #1e40af !important;
      color: #fff !important;
    }
    
    .text-primary {
      color: #1e3a8a !important;
    }
    
    .bg-primary {
      background-color: #1e3a8a !important;
    }
    
    .border-primary {
      border-color: #1e3a8a !important;
    }
    
    a {
      color: #1e3a8a;
    }
    
    a:hover {
      color: #1e40af;
    }
    
    .dropdown-item.active {
      background-color: #1e3a8a;
      color: white;
      font-weight: bold;
    }
    .dropdown-item.active:hover {
      background-color: #1e40af;
      color: white;
    }
    .dropdown-item:not(.active):hover {
      background-color: #f8f9fa;
    }
    
    /* Icon colors - primary dark blue */
    .btn-split .fab,
    .btn-split .fab span,
    .btn-split .fab .mai-thumbs-up,
    .btn-split .fab span.mai-thumbs-up,
    .btn-split .fab span.mai-thumbs-up:before {
      color: #1e3a8a !important;
    }
    
    /* All mai icons in btn-split should be primary color */
    .btn-split .fab [class*="mai-"]:before {
      color: #1e3a8a !important;
    }
  </style>

</head>
<body>

  <!-- Back to top button -->
  <div class="back-to-top"></div>

  <header>
    <nav class="navbar navbar-expand-lg navbar-light bg-white sticky" data-offset="500">
      <div class="container">
        <a href="/" class="navbar-brand">
            <img src="{{ url('/post_images/'.$info->image) }}" alt="logo" style="max-width: 150px">
           </a>

        <button class="navbar-toggler" data-toggle="collapse" data-target="#navbarContent" aria-controls="navbarContent" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>

        <div class="navbar-collapse collapse" id="navbarContent">
          <ul class="navbar-nav ml-auto">
       
            <li class="nav-item">
              <a class="nav-link" href="{{route('about-us')}}">{{__('front.about_us')}}</a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="{{ route('services') }}">{{__('front.services')}}</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="{{route('templates')}}">{{__('front.templates')}}</a>
              </li>
            <li class="nav-item">
              <a class="nav-link" href="{{route('blogs')}}">{{__('front.blogs')}}</a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="{{route('contact')}}">{{__('front.contact')}}</a>
            </li>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle" href="#" id="languageDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                @if($selectedLang == 'TR')
                  🇹🇷 TR
                @else
                  🇬🇧 EN
                @endif
              </a>
              <div class="dropdown-menu dropdown-menu-right" aria-labelledby="languageDropdown">
                <a class="dropdown-item {{$selectedLang == 'TR' ? 'active' : ''}}" href="{{route('change-lang', ['lang' => 'TR'])}}">
                  🇹🇷 Türkçe @if($selectedLang == 'TR') ✓ @endif
                </a>
                <a class="dropdown-item {{$selectedLang == 'EN' ? 'active' : ''}}" href="{{route('change-lang', ['lang' => 'EN'])}}">
                  🇬🇧 English @if($selectedLang == 'EN') ✓ @endif
                </a>
              </div>
            </li>
     
            <li class="nav-item">
              <a class="btn btn-primary ml-lg-2" href="{{route('check-demo')}}">{{__('front.check_demo')}}</a>
            </li>
          </ul>
        </div>

      </div>
    </nav>


  </header>
  @yield('content')
  <footer class="page-footer bg-image" style="background-image: url({{ url('front_assets/img/world_pattern.svg') }});">
    <div class="container">
      <div class="row mb-5">
        <div class="col-lg-3 py-3">
          <img src="{{ url('/post_images/'.$footer->image) }}" alt="logo" style="max-width: 150px">
          <p>{{ $footer->prologue }} </p>

          <div class="social-media-button">
            <a href="#"><span class="mai-logo-facebook-f"></span></a>
            <a href="#"><span class="mai-logo-twitter"></span></a>
            <a href="#"><span class="mai-logo-google-plus-g"></span></a>
            <a href="#"><span class="mai-logo-instagram"></span></a>
            <a href="#"><span class="mai-logo-youtube"></span></a>
          </div>
        </div>
        <div class="col-lg-3 py-3">
          <h5>Menu</h5>
          <ul class="footer-menu">
            <li><a href="{{route('about-us')}}">{{__('front.about_us')}}</a></li>
            <li><a href="{{route('services')}}">{{__('front.services')}}</a></li>
            <li><a href="{{route('templates')}}">{{__('front.templates')}}</a></li>
            <li><a href="{{route('blogs')}}">{{__('front.blogs')}}</a></li>
            <li><a href="{{route('contact')}}">{{__('front.contact')}}</a></li>
          </ul>
        </div>
        <div class="col-lg-3 py-3">
          <h5>{{__('front.contact_us')}}</h5>
          <p>{{$footer->title}}</p>
          <a href="#" class="footer-link">{{ $footer->second_title }}</a>
          <a href="mailto:{{ $footer->third_title }}" class="footer-link">{{ $footer->third_title }}</a>
        </div>
        <div class="col-lg-3 py-3">
          <h5>{{__('front.newsletter')}}</h5>
          <p>{{ __('front.newsletter_text') }}.</p>
          <form id="newsletter_form" action="#">
            @csrf
            <input type="text" class="form-control mb-2" id="newsletter_name" name="name" placeholder="{{ __('front.name') }}" required />
            <input type="email" class="form-control mb-2" id="newsletter_email" name="email" placeholder="{{ __('front.email') }}" required />
          
            <button type="submit" id="submit_button_newsletter" class="btn btn-success btn-block mt-2">
              <span id="submit_text_newsletter">{{__('front.subscribe')}}</span>
              <span id="submit_loading_newsletter" style="display: none;">
                <i class="icon-spinner icon-spin"></i> {{__('front.sending')}}...
              </span>
            </button>
          </form>
        </div>
      </div>

      <p class="text-center" id="copyright">Copyright &copy; {{ date('Y') }} KRPWEB </p>
    </div>
  </footer>

<script src="{{ url('front_assets/js/jquery-3.5.1.min.js') }}"></script>

<script src="{{ url('front_assets/js/bootstrap.bundle.min.js') }}"></script>

<script src="{{ url('front_assets/js/google-maps.js') }}"></script>

<script src="{{ url('front_assets/vendor/wow/wow.min.js') }}"></script>

<script src="{{ url('front_assets/js/theme.js') }}"></script>

@push('scripts')
<script src="{{ url('assets/js/sweetalert2@11.js') }}" type="text/javascript"></script>
<script src="{{ url('assets/js/saveV3.js') }}" type="text/javascript"></script>
<script>
(function() {
    'use strict';
    
    function initNewsletterForm() {
        if (typeof jQuery === 'undefined' || typeof save === 'undefined') {
            setTimeout(initNewsletterForm, 100);
            return;
        }
        
        var $ = jQuery;
        
        function newsletterFormSubmit(event) {
            event.preventDefault();
            
            // Hata sınıflarını temizle
            $('#newsletter_name').removeClass('border-danger');
            $('#newsletter_email').removeClass('border-danger');
            
            const name = $('#newsletter_name').val().trim();
            const email = $('#newsletter_email').val().trim();
            
            // Validasyon kontrolleri
            if (name === '') {
                $('#newsletter_name').focus();
                $('#newsletter_name').addClass('border-danger');
                Swal.fire({
                    icon: 'error',
                    title: 'Hata!',
                    text: '{{__('front.name')}} alanı zorunludur.'
                });
                return false;
            }
            
            if (email === '') {
                $('#newsletter_email').focus();
                $('#newsletter_email').addClass('border-danger');
                Swal.fire({
                    icon: 'error',
                    title: 'Hata!',
                    text: '{{__('front.email')}} alanı zorunludur.'
                });
                return false;
            }
            
            // Email format kontrolü
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                $('#newsletter_email').focus();
                $('#newsletter_email').addClass('border-danger');
                Swal.fire({
                    icon: 'error',
                    title: 'Hata!',
                    text: 'Geçerli bir e-posta adresi giriniz.'
                });
                return false;
            }
            
            // Form verilerini hazırla
            const formData = new FormData(document.getElementById('newsletter_form'));
            
            // saveV3.js ile kaydet
            save(formData, '{{ route('newsletter_post') }}', 'message_form_newsletter', 'submit_button_newsletter', '').then(function() {
                // Form başarıyla gönderildikten sonra resetle
                $('#newsletter_form')[0].reset();
            });
            
            return false;
        }
        
        // Form submit event listener
        $('#newsletter_form').on('submit', newsletterFormSubmit);
    }
    
    // DOM hazır olduğunda veya jQuery yüklendiğinde çalıştır
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initNewsletterForm);
    } else {
        initNewsletterForm();
    }
})();
</script>
@endpush

@stack('scripts')
  
</body>
</html>