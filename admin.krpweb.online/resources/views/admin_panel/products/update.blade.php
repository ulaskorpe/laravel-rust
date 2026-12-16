@extends('admin_panel.main_layout')

@section('css')
<link rel="stylesheet" type="text/css" href="{{url('/richtexteditor/rte_theme_default.css')}}">
@endsection

@section('content')
<div class="row match-height">
    <div class="col-md-12">
        <div class="card" style="min-height: 650px;">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="mb-0">{{ __('products.update_title') }}</h3>
            </div>
            <div class="card-body collapse in">
                <div class="card-block" style="padding-left: 30px;padding-right: 30px;">
                    <ul class="nav nav-tabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link {{ $tab == 0 ? 'active' : '' }}" id="info-tab" data-toggle="tab" href="#info" aria-controls="info" role="tab" aria-selected="{{ $tab == 0 ? 'true' : 'false' }}">{{ __('products.tab_info') }}</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $tab == 1 ? 'active' : '' }}" id="images-tab" data-toggle="tab" href="#images" aria-controls="images" role="tab" aria-selected="{{ $tab == 1 ? 'true' : 'false' }}">{{ __('products.tab_images') }}</a>
                        </li>
                        {{-- Comments şimdilik ignore ediliyor --}}
                        {{-- <li class="nav-item">
                            <a class="nav-link {{ $tab == 2 ? 'active' : '' }}" id="comments-tab" data-toggle="tab" href="#comments" aria-controls="comments" role="tab" aria-selected="{{ $tab == 2 ? 'true' : 'false' }}">Yorumlar ({{ $product->comments ? $product->comments->count() : 0 }})</a>
                        </li> --}}
                        {{-- <li class="nav-item">
                            <a class="nav-link {{ $tab == 3 ? 'active' : '' }}" id="bids-tab" data-toggle="tab" href="#bids" aria-controls="bids" role="tab" aria-selected="{{ $tab == 3 ? 'true' : 'false' }}">{{ __('products.tab_bids') }} ({{ $product->bids ? $product->bids->count() : 0 }})</a>
                        </li> --}}
                    </ul>
                    <div class="tab-content" style="padding: 20px 10px;">
                        <div class="tab-pane {{ $tab == 0 ? 'active' : '' }}" id="info" role="tabpanel" aria-labelledby="info-tab">
                            @include('admin_panel.products.tabs.info')
                        </div>
                        <div class="tab-pane {{ $tab == 1 ? 'active' : '' }}" id="images" role="tabpanel" aria-labelledby="images-tab">
                            @include('admin_panel.products.tabs.images')
                        </div>
                        {{-- Comments şimdilik ignore ediliyor --}}
                        {{-- <div class="tab-pane {{ $tab == 2 ? 'active' : '' }}" id="comments" role="tabpanel" aria-labelledby="comments-tab">
                            @include('admin_panel.products.tabs.comments')
                        </div> --}}
                        {{-- <div class="tab-pane {{ $tab == 3 ? 'active' : '' }}" id="bids" role="tabpanel" aria-labelledby="bids-tab">
                            @include('admin_panel.products.tabs.bids')
                        </div> --}}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ url('assets/js/jquery3.7.1.js') }}" type="text/javascript"></script>
<script src="{{ url('assets/js/sweetalert2@11.js') }}" type="text/javascript"></script>
<script src="{{ url('assets/js/saveV3.js') }}" type="text/javascript"></script>
@endsection

