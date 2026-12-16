@extends('front.main_template')

@section('content')
  <div class="page-section pt-5">
    <div class="container">
      <nav aria-label="Breadcrumb">
        <ul class="breadcrumb p-0 mb-0 bg-transparent">
          <li class="breadcrumb-item"><a href="{{ route('index') }}">{{ __('front.homepage') }}</a></li>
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
                  <a href="#" class="tag-cloud-link">{{ $keyword->name }}</a>
                @endforeach
              </div>
              @endif
            </div>
            <div class="post-content">
              {!! $post->content !!}
            </div>
            
            @if(!empty($post->second_image))
            <div class="post-thumb mt-4">
              <img src="{{ url('post_images/'.$post->second_image) }}" alt="{{ $post->title }}" style="width: 100%; height: auto;">
            </div>
            @endif
            
            @if(!empty($post->content_2))
            <div class="post-content mt-4">
              {!! $post->content_2 !!}
            </div>
            @endif
            
            @if(!empty($post->link))
            <div class="mt-4">
              <a href="{{ $post->link }}" target="_blank" class="btn btn-primary btn-lg">
                {{ __('front.take_a_look') }}  
              </a>
            </div>
            @endif
          </div>

          <div class="comment-form-wrap pt-5">
            <h2 class="mb-5">{{__('front.ask_for_detail')}}</h2>
            <form id="package_contact_form" class="">
              @csrf
              <input type="hidden" name="template_id" value="{{ $post->id }}">
              <div class="form-row form-group">
                <div class="col-md-6">
                  <label for="name_surname">{{__('front.name_surname')}} *</label>
                  <input type="text" class="form-control" id="name_surname" name="name_surname">
                </div>
                <div class="col-md-6">
                  <label for="email">{{__('front.email')}} *</label>
                  <input type="email" class="form-control" id="email" name="email">
                </div>
              </div>
              <div class="form-group">
                <label for="phone">{{__('front.phone')}}</label>
                <input type="text" class="form-control" id="phone" name="phone">
              </div>

              <div class="form-group">
                <label for="domain_name">{{__('front.domain_name')}}</label>
                <input type="text" class="form-control" id="domain_name" name="domain_name" placeholder="example.com">
              </div>
  
              <div class="form-group">
                <label for="message">{{__('front.message')}} *</label>
                <textarea name="message" id="message" cols="30" rows="8" class="form-control"></textarea>
              </div>
              <div class="form-group">
                <button type="submit" id="submit_button_package_contact" class="btn btn-primary">
                  <span id="submit_text_package_contact">{{__('front.send')}}</span>
                  <span id="submit_loading_package_contact" style="display: none;">
                    <i class="icon-spinner icon-spin"></i> {{__('front.sending')}}...
                  </span>
                </button>
              </div>
  
            </form>
          </div>

        </div>
        <div class="col-lg-4">
          <div class="widget">
            <!-- Widget recent packages -->
            <div class="widget-box">
              <h4 class="widget-title">{{__('front.similar_packages')}}</h4>
              <div class="divider"></div>

              @foreach($similarPackages as $similarPackage)
              <div class="blog-item">
                  <a class="post-thumb" href="{{ route('package-detail', ['slug' => Str::slug($similarPackage->title), 'id' => $similarPackage->id]) }}">
                    <img src="{{ url('post_images/'.$similarPackage->image) }}" alt="{{ $similarPackage->title }}">
                  </a>
                  <div class="content">
                    <h6 class="post-title"><a href="{{ route('package-detail', ['slug' => Str::slug($similarPackage->title), 'id' => $similarPackage->id]) }}">{{ $similarPackage->title }}</a></h6>
                    <div class="meta">
                      <a href="#"><span class="mai-calendar"></span> {{ $similarPackage->created_at->format('d.m.Y') }}</a>
                    </div>
                  </div>
              </div>
              @endforeach

            </div>

            <!-- Widget Tag Cloud -->
            @if($postKeywords->count() > 0)
            <div class="widget-box">
              <h4 class="widget-title">{{__('front.tags')}}</h4>
              <div class="divider"></div>

              <div class="tag-clouds">
                @foreach($postKeywords as $keyword)
                  <a href="#" class="tag-cloud-link">{{ $keyword->name }}</a>
                @endforeach
              </div>
            </div>
            @endif

          </div>
        </div>
      </div>

    </div>
  </div>
@endsection

@push('scripts')
<script src="{{ url('assets/js/sweetalert2@11.js') }}" type="text/javascript"></script>
<script src="{{ url('assets/js/saveV3.js') }}" type="text/javascript"></script>
<script>
(function() {
    'use strict';
    
    function initPackageContactForm() {
        if (typeof jQuery === 'undefined' || typeof save === 'undefined') {
            setTimeout(initPackageContactForm, 100);
            return;
        }
        
        var $ = jQuery;
        
        function packageContactFormSubmit(event) {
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
            const formData = new FormData(document.getElementById('package_contact_form'));
            formData.set('message', finalMessage);
            
            // saveV3.js ile kaydet
            save(formData, '{{ route('contact_post') }}', 'message_form_package_contact', 'submit_button_package_contact', '').then(function() {
                // Form başarıyla gönderildikten sonra resetle
                $('#package_contact_form')[0].reset();
            });
            
            return false;
        }
        
        // Form submit event listener
        $('#package_contact_form').on('submit', packageContactFormSubmit);
    }
    
    // DOM hazır olduğunda veya jQuery yüklendiğinde çalıştır
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPackageContactForm);
    } else {
        initPackageContactForm();
    }
})();
</script>
@endpush

