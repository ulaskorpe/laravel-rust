@extends("admin_panel.main_layout")

@section("css")


<link rel="stylesheet" type="text/css" href="{{url('/robust-assets/css/dataTables.bootstrap5.min.css')}}">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">

@endsection
@section('content')

<div class="row match-height">
    <div class="col-md-12">


        <div class="card" style="min-height: 1068px;">


            <div class="card-header d-flex align-items-center justify-content-between">
                <div class="row"  >
                    <div class="col-md-6" >
                      <h1> {{ __('menu.user_messages') }}</h1>
                    </div>
                    <div class="col-md-5" >
                    </div>
                    <div class="col-1 col-md-1">


                    </div>
                    <div class="col-1 d-flex flex-row-reverse">



                    </div>

                </div>



            </div>
            <div class="card-body collapse in">
                <div class="card-block">
                    <table id="example" class="table table-striped table-bordered">
                        <thead>
                            <tr>

                                <th>{{ __('menu.sender') }}</th>

                              
                                <th>{{ __('menu.read') }}</th>
                                <th>{{ __('menu.creation_date') }}</th>
                                <th>#</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($posts as $post)
                                <tr>

                                    <td>{{$post['name_surname']}}
                                                <br>
                                                {{$post['email']}}<br>{{$post['phone']}}

                                    </td>

                                    
                                    <td>

                                        @if($post['is_read'])
                                        <i class="bi bi-check-circle-fill"></i>
                                            @if($post['reply_text'])
                                            <br>( {{ __('menu.replied') }} )
                                            @endif

                                        @else

                                        <i class="bi bi-x-circle-fill"></i>
                                        @endif

                                    </td>



                                    <td>{{ \Carbon\Carbon::parse($post->created_at)->format('d.m.Y H:i') }}   </td>

                                    <td  >
                                        <button class="btn btn-sm btn-info" title="{{ __('menu.view') }}" onclick="viewMessage({{$post->id}})">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <button class="jsgrid-button jsgrid-edit-button btn btn-sm btn-success" title="{{ __('menu.edit') }}" onclick="updateItem({{$post->id}})">
                                            <i class="bi bi-pencil"></i>
                                        </button>

                                        <button class="jsgrid-button jsgrid-delete-button btn btn-sm btn-danger" title="{{ __('menu.delete') }}" onclick="deleteContent({{$post->id}})">
                                            <i class="bi bi-trash"></i>
                                        </button>






                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>


</div>

<!-- Mesaj Görüntüleme Modal -->
<div class="modal fade" id="messageModal" tabindex="-1" role="dialog" aria-labelledby="messageModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="messageModalLabel">{{ __('menu.message_detail') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <table class="table table-bordered">
                    <tr>
                        <td style="width: 20%"><strong>{{ __('menu.sender') }}:</strong></td>
                        <td id="modal_name_surname"></td>
                    </tr>
                    <tr>
                        <td style="width: 20%"><strong>{{ __('menu.email') }}:</strong></td>
                        <td id="modal_email"></td>
                    </tr>
                    <tr>
                        <td style="width: 20%"><strong>{{ __('menu.phone') }}:</strong></td>
                        <td id="modal_phone"></td>
                    </tr>
                    <tr id="modal_customer_row" style="display: none;">
                        <td style="width: 20%"><strong>{{ __('menu.customer') }}:</strong></td>
                        <td id="modal_customer"></td>
                    </tr>
                    <tr id="modal_website_row" style="display: none;">
                        <td style="width: 20%"><strong>{{ __('menu.websites') }}:</strong></td>
                        <td id="modal_website"></td>
                    </tr>
                    <tr id="modal_treatment_row" style="display: none;">
                        <td style="width: 20%"><strong>{{ __('menu.treatment') }}:</strong></td>
                        <td id="modal_treatment"></td>
                    </tr>
                    <tr>
                        <td style="width: 20%"><strong>{{ __('menu.message') }} :</strong></td>
                        <td id="modal_message" style="white-space: pre-wrap;"></td>
                    </tr>
                    <tr>
                        <td style="width: 20%"><strong>{{ __('menu.used_form') }}:</strong></td>
                        <td id="modal_used_form"></td>
                    </tr>
                    <tr>
                        <td style="width: 20%"><strong>{{ __('menu.creation_date') }}:</strong></td>
                        <td id="modal_created_at"></td>
                    </tr>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('menu.close') }}</button>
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


    $(document).ready(function () {

        $('#example').DataTable();

    });



    // Mesaj verilerini saklamak için
    var messagesData = {
        @foreach ($posts as $post)
        {{$post->id}}: {
            name_surname: @json($post->name_surname ?? ''),
            email: @json($post->email ?? ''),
            phone: @json($post->phone ?? ''),
            message: @json($post->message ?? ''),
            used_form: @json($post->used_form ?? ''),
            created_at: @json(\Carbon\Carbon::parse($post->created_at)->format('d.m.Y H:i')),
            customer_name: @json($post->customer ? $post->customer->name : null),
            website_domain: @json($post->website ? $post->website->domain : null)
        },
        @endforeach
    };

    function viewMessage(id){
        var message = messagesData[id];
        if(message){
            $('#modal_name_surname').text(message.name_surname || '-');
            $('#modal_email').text(message.email || '-');
            $('#modal_phone').text(message.phone || '-');
            $('#modal_message').text(message.message || '-');
            $('#modal_used_form').text(message.used_form || '-');
            $('#modal_created_at').text(message.created_at);
            
            if(message.customer_name){
                $('#modal_customer').text(message.customer_name);
                $('#modal_customer_row').show();
            } else {
                $('#modal_customer_row').hide();
            }
            
            if(message.website_domain){
                $('#modal_website').text(message.website_domain);
                $('#modal_website_row').show();
            } else {
                $('#modal_website_row').hide();
            }
            
            $('#modal_treatment_row').hide();
            
            // Contact kaydını okundu işaretle (customer_id backend'de session ile kontrol edilir)
            $.ajax({
                url: "{{ route('admin-messages-mark-read', '') }}/" + id,
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || $('#_token').val(),
                    'Accept': 'application/json'
                },
                success: function() {
                    // Tabloda bu satırın okundu ikonunu güncelle
                    $('#example').find('button[onclick*="viewMessage(' + id + ')"]').closest('tr').find('td:eq(1)').html('<i class="bi bi-check-circle-fill"></i>');
                }
            });
            
            setTimeout(function() {
                if (typeof $.fn.modal !== 'undefined') {
                    $('#messageModal').modal('show');
                } else {
                    showModal();
                }
            }, 100);
        }
    }
    
    // Modal'ı manuel olarak göster
    function showModal() {
        $('#messageModal').css('display', 'block');
        $('#messageModal').addClass('show');
        $('body').addClass('modal-open');
        $('.modal-backdrop').remove();
        $('body').append('<div class="modal-backdrop fade show"></div>');
    }
    
    // Modal'ı kapat
    function closeModal() {
        if (typeof $.fn.modal !== 'undefined') {
            $('#messageModal').modal('hide');
        } else {
            $('#messageModal').removeClass('show');
            $('#messageModal').css('display', 'none');
            $('body').removeClass('modal-open');
            $('.modal-backdrop').remove();
        }
    }
    
    // Modal kapatma işlevi
    $(document).on('click', '#messageModal .close, #messageModal [data-dismiss="modal"], .modal-backdrop', function() {
        closeModal();
    });

    function updateItem(id){
        window.open("{{route('admin-messages-detail', '')}}/"+id,"_self");
    }


    function deleteContent(id){
            Swal.fire({
            title: '{{ __('menu.message_delete_confirm') }}',

            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '{{ __('menu.yes') }}',
            cancelButtonText: '{{ __('menu.no') }}'
        }).then((result) => {
            // If confirmed
            if (result.isConfirmed) {
                window.open("{{route('admin-messages-delete', '')}}/"+id,"_self");
            }
        });
        }
</script>
@endsection
