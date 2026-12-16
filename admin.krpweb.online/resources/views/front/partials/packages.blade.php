
<div class="page-section">
    <div class="container">
      <div class="text-center wow fadeInUp">
        <div class="subhead">{{__('front.krp_packages')}}</div>
        <h2 class="title-section">{{__('front.choose_right_package')}}</h2>
        <div class="divider mx-auto"></div>
      </div>
      <div class="row mt-5">
        @foreach($packages as $package)
        <div class="col-lg-4 py-3 wow zoomIn">
          <div class="card-pricing">
            <div class="header">
              <h3>{{$package->title}}</h3>
               
           
            </div>
            <div class="body">
             {{$package->prologue}}
            </div>
            <div class="footer">
              <a href="{{ route('package-detail',['slug'=>Str::slug($package->title),'id'=>$package->id]) }}" class="btn btn-primary">{{__('front.take_a_look')}}</a>
            </div>
          </div>
        </div>
        @endforeach
      </div>
    </div> <!-- .container -->
  </div> <!-- .page-section -->