@extends('front.main_template')

@section('content')
<div class="container">
  <div class="page-banner" style="background-image: url('{{ url('images/contact-banner.jpg') }}'); background-size: cover; background-position: center;">
    <div class="row justify-content-center align-items-center h-100">
      <div class="col-md-6">
   
        <h1 class="text-center">{{__('front.contact_us')}}</h1>
      </div>
    </div>
  </div>
</div>

<div class="page-section">
  <div class="container">
    <div class="row text-center align-items-center">
      <div class="col-lg-4 py-3">
        <div class="display-4 text-center text-primary"><span class="mai-pin"></span></div>
        <p class="mb-3 font-weight-medium text-lg">{{__('front.address')}}</p>
        <p class="mb-0 text-secondary">{{ $footer->title ?? '' }}</p>
      </div>
      <div class="col-lg-4 py-3">
        <div class="display-4 text-center text-primary"><span class="mai-call"></span></div>
        <p class="mb-3 font-weight-medium text-lg">{{__('front.phone')}}</p>
        <p class="mb-0"><a href="tel:{{ $footer->second_title ?? '' }}" class="text-secondary">{{ $footer->second_title ?? '' }}</a></p>
      </div>  
      <div class="col-lg-4 py-3">
        <div class="display-4 text-center text-primary"><span class="mai-mail"></span></div>
        <p class="mb-3 font-weight-medium text-lg">{{__('front.email')}}</p>
        <p class="mb-0"><a href="mailto:{{ $footer->third_title ?? '' }}" class="text-secondary">{{ $footer->third_title ?? '' }}</a></p>
      </div>
    </div>
  </div>

  <div class="container mt-4">
    <div class="row justify-content-center">
      <div class="col-lg-8 col-xl-6 mb-5 mb-lg-0">
        <form id="contact_form" class="contact-form py-5 px-lg-5">
          @csrf
          <h2 class="mb-4 font-weight-medium text-secondary">{{__('front.get_in_touch')}}</h2>
          <div class="row form-group">
            <div class="col-md-12 mb-3">
              <label class="text-black" for="name_surname">{{__('front.name_surname')}} *</label>
              <input type="text" id="name_surname" name="name_surname" class="form-control">
            </div>
          </div>
  
          <div class="row form-group">
            <div class="col-md-12">
              <label class="text-black" for="email">{{__('front.email')}} *</label>
              <input type="email" id="email" name="email" class="form-control">
            </div>
          </div>
  
          <div class="row form-group">
            <div class="col-md-12">
              <label class="text-black" for="phone">{{__('front.phone')}}</label>
              <input type="text" id="phone" name="phone" class="form-control">
            </div>
          </div>

          <div class="row form-group">
            <div class="col-md-12">
              <label class="text-black" for="domain_name">{{__('front.domain_name')}}</label>
              <input type="text" id="domain_name" name="domain_name" class="form-control" placeholder="example.com">
            </div>
          </div>
  
          <div class="row form-group">
            <div class="col-md-12">
              <label class="text-black" for="message">{{__('front.message')}} *</label>
              <textarea name="message" id="message" cols="30" rows="5" class="form-control" placeholder="{{__('front.write_your_message')}}"></textarea>
            </div>
          </div>
  
          <div class="row form-group mt-4">
            <div class="col-md-12">
              <button type="submit" id="submit_button_contact" class="btn btn-primary">
                <span id="submit_text_contact">{{__('front.send_message')}}</span>
                <span id="submit_loading_contact" style="display: none;">
                  <i class="icon-spinner icon-spin"></i> {{__('front.sending')}}...
                </span>
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script src="{{ url('assets/js/sweetalert2@11.js') }}" type="text/javascript"></script>
<script src="{{ url('assets/js/saveV3.js') }}" type="text/javascript"></script>
<script>
(function() {
    'use strict';
    
    function initContactForm() {
        if (typeof jQuery === 'undefined' || typeof save === 'undefined') {
            setTimeout(initContactForm, 100);
            return;
        }
        
        var $ = jQuery;
        
        function contactFormSubmit(event) {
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
            const formData = new FormData(document.getElementById('contact_form'));
            formData.set('message', finalMessage);
            
            // saveV3.js ile kaydet
            save(formData, '{{ route('contact_post') }}', 'message_form_contact', 'submit_button_contact', '').then(function() {
                // Form başarıyla gönderildikten sonra resetle
                $('#contact_form')[0].reset();
            });
            
            return false;
        }
        
        // Form submit event listener
        $('#contact_form').on('submit', contactFormSubmit);
    }
    
    // DOM hazır olduğunda veya jQuery yüklendiğinde çalıştır
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initContactForm);
    } else {
        initContactForm();
    }
})();
</script>
@endpush
@endsection
