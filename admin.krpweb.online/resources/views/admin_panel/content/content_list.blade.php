@extends("admin_panel.main_layout")

@section("css")


<link rel="stylesheet" type="text/css" href="{{url('/robust-assets/css/dataTables.bootstrap5.min.css')}}">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
<style>
  .krp-content-list-card-block {
    padding-left: 50px;
    padding-right: 50px;
  }
  /* Mobil: sadece başlık + altında güncelle/sil; tip, dil, tarih ve kopyala gizli */
  @media (max-width: 767.98px) {
    .krp-content-list-card-block {
      padding-left: 0 !important;
      padding-right: 0 !important;
    }
    #posts_table .dataTables_wrapper {
      padding-left: 0;
      padding-right: 0;
      margin-left: 0;
      margin-right: 0;
    }
    .krp-content-list-card-body {
      padding-left: 0 !important;
      padding-right: 0 !important;
    }
    table#example.content-list-table thead {
      display: none;
    }
    table#example.content-list-table tbody tr {
      display: flex;
      flex-direction: column;
      align-items: stretch;
      margin-bottom: 0.85rem;
      padding: 0.65rem 0.5rem;
      border: 1px solid #dee2e6 !important;
      border-radius: 6px;
      background: #fff;
    }
    table#example.content-list-table tbody td {
      display: block;
      width: 100% !important;
      border: none !important;
      padding: 0.2rem 0 !important;
    }
    table#example.content-list-table .cl-col-parent,
    table#example.content-list-table .cl-col-lang,
    table#example.content-list-table .cl-col-date {
      display: none !important;
    }
    table#example.content-list-table .cl-col-title {
      order: 1;
      font-weight: 600;
      padding-bottom: 0.35rem !important;
    }
    table#example.content-list-table .cl-col-actions {
      order: 2;
      margin-top: 0.35rem;
      padding-top: 0.5rem !important;
      border-top: 1px solid #eee;
    }
    table#example.content-list-table .cl-col-actions .cl-btn-copy {
      display: none !important;
    }
    /* Mobil: butonların yanında dil kısaltması */
    table#example.content-list-table .cl-col-actions .cl-lang-badge-mobile {
      display: inline !important;
      margin-left: 0.35rem;
      font-size: 0.8125rem;
      color: #555;
      font-weight: 600;
      vertical-align: middle;
      white-space: nowrap;
    }
  }
  @media (min-width: 768px) {
    .cl-lang-badge-mobile {
      display: none !important;
    }
  }
</style>

@endsection
@section('content')

<div class="row match-height">
    <div class="col-md-12">
        <div class="card" style="min-height: 1068px;">

            <div class="card-header d-flex align-items-center">
                <div class="row">

                    <div class="col-md-10">
                        <h3 class="mb-0">{{ $type ? $type->name . ' ' . __('content.list') : __('content.content_list') }}</h3>
            
                    </div>
                    <div class="col-md-2 d-flex justify-content-end"  >
                        @if(session()->get('customer_id') && session()->get('website_id') && count($types) > 0 && empty($single))
                        <button class="btn btn-primary align-self-end" onclick="createItem()"  >
                            <i class="bi bi-plus-circle"></i> {{ __('content.new_content_btn') }}
                        </button>
                    @endif
                </div>
            
            
            </div>
            <div class="card-body collapse in krp-content-list-card-body">
                <div class="card-block krp-content-list-card-block">
                    <div id="type_id_div">
                        @if(session()->get('customer_id') && session()->get('website_id') 
                         )
                            <div class="row form-group">
                                <div class="col col-md-3">
                                    <label for="type_id" class="form-control-label"><b>{{ __('content.type') }} <span class="text-danger">*</span></b></label>
                                </div>
                                <div class="col-12 col-md-9">
                                    <select name="type_id" id="type_id" class="form-control" onchange="loadPosts()">
                                        <option value="">{{ __('content.all_types') }}</option>
                                        @foreach($types as $typeOption)
                                            <option value="{{ $typeOption->id }}" {{ $selectedTypeId == $typeOption->id ? 'selected' : '' }}>
                                                {{ $typeOption->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @endif
                    </div>

                    @if(session()->get('customer_id') && session()->get('website_id'))
                    <div class="row form-group">
                        <div class="col col-md-3">
                            <label for="lang" class="form-control-label"><b>{{ __('content.language') }}</b></label>
                        </div>
                        <div class="col-12 col-md-9">
                            <select name="lang" id="lang" class="form-control" onchange="loadPosts()">
                                <option value="all" @if($lang=='all' || !$lang) selected @endif>{{ __('content.all') }}</option>
                                @foreach($langs as $lg)
                                    <option value="{{$lg}}" @if($lang==$lg) selected @endif>{{$lg}}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    @endif

                    @php
                        // Üst kayıt kolonu: başka type satırında children = bu tip id/slug ise
                        $showParentColumn = ! empty($type)
                            && ! empty($hasParentType ?? false);
                        $parentPostFilterId = (int) ($parentPostFilterId ?? 0);
                        $listUrlBase = '';
                        if ($type) {
                            $listUrlBase = url('/content/list/' . $type->slug);
                            if (isset($lang) && $lang !== 'all' && $lang !== '') {
                                $listUrlBase .= '/' . $lang;
                            }
                        }
                        $adminLocale = strtolower(Session::get('admin_locale', 'tr'));
                        $typeDescriptionText = '';
                        if ($type && ! empty($type->description)) {
                            $d = $type->description;
                            if (is_array($d)) {
                                $typeDescriptionText = $d[$adminLocale] ?? $d['tr'] ?? $d['en'] ?? (string) reset($d);
                            }
                        }
                    @endphp
                    @if($type && $typeDescriptionText !== '')
                        <p class="text-muted mb-3 krp-type-description">{{ $typeDescriptionText }}</p>
                    @endif
                    @if($showParentColumn && !empty($parentPostFilter) && $listUrlBase !== '')
                        <div class="alert alert-info py-2 mb-3 d-flex align-items-center justify-content-between flex-wrap">
                            <span>{{ __('content.filtered_by_parent') }} <strong>{{ $parentPostFilter->title ?: ('#'.$parentPostFilter->id) }}</strong></span>
                            <a href="{{ $listUrlBase }}" class="btn btn-sm btn-outline-secondary">{{ __('content.clear_parent_filter') }}</a>
                        </div>
                    @endif

                    <div id="posts_table">
                    @if(count($posts) > 0)
                    <table id="example" class="table table-striped table-bordered content-list-table">
                        <thead>
                            <tr>
                                @if($showParentColumn)
                                    <th class="cl-col-parent">{{ __('content.linked_parent_post') }}</th>
                                @endif
                                <th class="cl-col-title">{{ __('content.title') }}</th>
                                <th class="cl-col-lang">{{ __('content.language') }}</th>
                                <th class="cl-col-date">{{ __('content.creation_date') }}</th>
                                <th class="cl-col-actions">#</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($posts as $post)
                                <tr>
                                    @if($showParentColumn)
                                        <td class="cl-col-parent">
                                            @if($post->parentPost && $listUrlBase !== '')
                                                <a href="{{ $listUrlBase }}?parent_post={{ $post->parentPost->id }}">{{ $post->parentPost->title }}</a>
                                            @elseif($post->parentPost)
                                                {{ $post->parentPost->title }}
                                            @else
                                                —
                                            @endif
                                        </td>
                                    @endif
                                    <td class="cl-col-title" style="width: 20%" >{{ $post->title }}</td>
                                    <td class="cl-col-lang" style="width: 15%" >{{ $post->lang }}
                                        @if($post->type && !$post->type->single && $post->count > 0)
                                        <br>
                                        <span class="text-danger">{{ __('content.count') }} : {{ $post->count }}</span>
                                        @endif
                                    </td>
                                    <td class="cl-col-date">{{ \Carbon\Carbon::parse($post->created_at)->format('d.m.y') }}   </td>
                                    <td class="cl-col-actions" style="width: 20%" >
                                        <button class="jsgrid-button jsgrid-edit-button btn btn-sm btn-success" title="{{ __('content.edit') }}" onclick="updateItem({{$post->id}})">
                                            <i class="bi bi-pencil"></i>
                                        </button>

                                        
                                      
                                        @if( $post->type()->first()['single'] == false)

                                        @if($post->copied == 0)
                                        <button class="jsgrid-button jsgrid-delete-button btn btn-sm btn-primary cl-btn-copy" title="{{ __('content.copy_other_languages') }}" onclick="copyOtherLanguages({{$post->id}}, '{{$post->type()->first()->slug}}', '{{$post->lang}}')">
                                            <i class="bi bi-copy"></i>  
                                        </button>
                                        @endif
                                        <button class="jsgrid-button jsgrid-delete-button btn btn-sm btn-danger" title="{{ __('content.delete') }}" onclick="deleteContent({{$post->id}})">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                        @endif
                                        <span class="cl-lang-badge-mobile">({{ strtolower((string) $post->lang) }})</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @else
                    <div class="alert alert-info">
                        <p>{{ __('content.no_content') }}</p>
                    </div>
                    @endif
                    </div>
                </div>
            </div>
        </div>
    </div>


</div>
@endsection

@section('scripts')

<script src="{{url('/robust-assets/js/jquery.dataTables.min.js')}}" type="text/javascript"></script>
<script src="{{url('/robust-assets/js/dataTables.bootstrap5.min.js')}}" type="text/javascript"></script>

<script src="{{url('/assets/js/saveV3.js')}}" type="text/javascript"></script>


    <!-- /build-->
<script>

    function loadPosts() {
        var typeSlug = $('#type_id').val();
        var lang = $('#lang').val();
        
        var url = "{{route('content-list', [''])}}";
        if(typeSlug) {
            url += "/" + typeSlug;
        }
        if(lang && lang !== 'all') {
            url += "/" + lang;
        }
        var params = new URLSearchParams(window.location.search);
        var parentPost = params.get('parent_post');
        if (parentPost) {
            url += (url.indexOf('?') >= 0 ? '&' : '?') + 'parent_post=' + encodeURIComponent(parentPost);
        }
        window.location.href = url;
    }

    $(document).ready(function () {
        @if(count($posts) > 0)
        $('#example').DataTable({
            autoWidth: false
        });
        @endif
    });


 
    function createItem(){
        var typeId = "{{ $selectedTypeId ?? '' }}";
        var url = "{{ route('content-create') }}";
        if (typeId) url += '?type_id=' + typeId;
        window.open(url, "_self");
    }

    function updateItem(id){
        var url = "{{route('content-update', ':id')}}";
        url = url.replace(':id', id);
        window.open(url,"_self");
    }

    function deleteContent(id){
            Swal.fire({
            title: '{{ __('content.delete_confirm') }}',

            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '{{ __('content.yes') }}',
            cancelButtonText: '{{ __('content.no') }}'
        }).then((result) => {
            // If confirmed
            if (result.isConfirmed) {
                var url = "{{route('content-delete', ':id')}}";
                url = url.replace(':id', id);
                window.open(url,"_self");
            }
        });
        }
function copyOtherLanguages(postId, typeSlug, lang) {
    Swal.fire({
        title: '{{ __('content.copy_to_other_languages') }}',
        text: 'Diğer dillere bir kopyası oluşturulacak',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: '{{ __('content.yes') }}',
        cancelButtonText: '{{ __('content.no') }}'
    }).then((result) => {
        if (result.isConfirmed) {
            // AJAX ile copy işlemini başlat
            $.ajax({
                url: '{{ route('content-copy-others') }}',
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    post_id: postId,
                    slug: typeSlug,
                    lang: lang
                },
                success: function(response) {
                    var message = 'İçerik diğer dillere kopyalandı';
                    if (response && response.data && response.data.message) {
                        message = response.data.message;
                    } else if (response && response.message) {
                        message = response.message;
                    }
                    Swal.fire({
                        title: 'Başarılı!',
                        text: message,
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(function() {
                        location.reload();
                    });
                },
                error: function(xhr) {
                    var errorMsg = 'Bir hata oluştu';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        title: 'Hata!',
                        text: errorMsg,
                        icon: 'error'
                    });
                }
            });
        }
    });
}

@if($type)
function copyOthers(){
Swal.fire({
            title: '{{$type->name}} {{ __('content.copy_to_other_languages') }}',

            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '{{ __('content.yes') }}',
            cancelButtonText: '{{ __('content.no') }}'
        }).then((result) => {
            // If confirmed/copy_others/{type}/{lang}
            if (result.isConfirmed) {
                var formData = new FormData(document.getElementById('copy-form'));
 //console.log(formData);
 $('#submit_button').prop('disabled',true);
 save(formData, "{{route('content-copy-others')}}", '', '');

setTimeout(() => {
   // window.open("/admin-panel/content/list/{{$type->slug}}/{{$lang}}", "_self")
   $('#submit_button').prop('disabled',false);
}, 2000);
            }
        });
        }
@endif

</script>
@endsection
