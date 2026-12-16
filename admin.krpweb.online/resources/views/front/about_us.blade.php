@extends('front.main_template')

@section('content')
<div class="container">
  <div class="page-banner" style="background-image: url('{{ url('post_images/'.$about_us->third_image) }}'); background-size: cover; background-position: center;">
    <div class="row justify-content-center align-items-center h-100">
      <div class="col-md-6">
        <h1 class="text-center">{{ __('front.about_us') }}</h1>
      </div>
    </div>
  </div>
</div>

<div class="page-section">
  <div class="container">
    <div class="row align-items-center">
      <div class="col-lg-6 py-3">
        <h2 class="title-section">{{ $about_us->title }}</h2>
        <div class="divider"></div>

        <p>{{$about_us->content}}</p>
      </div>
      <div class="col-lg-6 py-3">
        <div class="img-fluid py-3 text-center">
          <img src="{{ url('post_images/'.$about_us->image) }}" alt="" style="width: 100%;max-height: 300px; object-fit: cover;">
        </div>
      </div>
    </div>
  </div>
</div>
 
<div class="page-section">
  <div class="container">
    <div class="row align-items-center">
            <div class="col-lg-6 py-3">
        <div class="img-fluid py-3 text-center vertical-align-top">
          <img src="{{ url('post_images/'.$about_us->second_image) }}" alt="" style="width: 100%;max-height: 300px; object-fit: cover;">
        </div>
      </div>
      <div class="col-lg-6 py-3">
      
     
        <p>{{$about_us->content_2}}</p>
      </div>

    </div>
  </div>
</div>

@include('front.partials.packages')

@endsection
