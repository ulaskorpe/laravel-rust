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
                <h1 class="mb-0">{{ __('menu.message_detail') }}</h1>
                <button class="btn btn-secondary" onclick="window.open('{{route('admin-messages')}}','_self')">{{ __('menu.back') }}</button>
            </div>
            <div class="card-body collapse in">
                <div class="card-block">
                    <div class="row">
                        <div class="col-1 d-flex flex-row-reverse">
                        <form id="content-form" name="content-form"
                        action="#" method="post" enctype="multipart/form-data" onsubmit="return false">
                        <input type="hidden" name="id" id="id" value="{{$contact['id']}}">
                        <input type="hidden" name="_token" id="_token" value="{{ csrf_token() }}">
                        <table id="example" class="table table-striped table-bordered">
                            <tr><td style="width: 20%">{{ __('menu.sender') }} :</td><td>{{$contact['name_surname']}}</td></tr>
                            <tr><td style="width: 20%">{{ __('menu.email') }} :</td><td>{{$contact['email']}}</td></tr>
                            <tr><td style="width: 20%">{{ __('menu.phone') }} :</td><td>{{$contact['phone']}}</td></tr>
                            @if($contact['treatment_id'])
                            <tr><td style="width: 20%">{{ __('menu.treatment') }} :</td><td>{{$contact->treatment()->first()->title}}</td></tr>
                            @endif
                            <tr><td style="width: 20%">{{ __('menu.message') }} :</td><td>{{$contact['message']}}</td></tr>

                            <tr><td style="width: 20%">{{ __('menu.used_form') }} :</td><td>{{$contact['used_form']}}</td></tr>
                            <tr><td colspan="2" style="text-align: center"><b>{{ __('menu.reply_message') }}</b></td></tr>

                            <tr><td style="width: 20%">{{ __('menu.reply_subject') }} :</td><td>
                                <input type="text" id="reply_subject" name="reply_subject"  value="{{$contact['reply_subject']}}" class="form-control">
                            </div>
                            </td></tr>
                            <tr><td style="width: 20%">{{ __('menu.reply_text') }} :</td><td>

                                <textarea name="reply_text" id="reply_text" class="form-control" style="height: 300px;width:100%">{{$contact['reply_text']}}</textarea>

                            </td></tr>
                            <tr><td></td><td>  <div class="col-12 col-md-9 "><button onclick="formSubmit()" id="submit_button"
                                class="btn btn-primary w-[200px]"  style="width: 300px"   >

                            @if($contact['reply_text'])
                                {{ __('menu.resend_message') }}
                            @else
                            {{ __('menu.reply') }}
                            @endif
                            </button></div></td></tr>
                        </table>
                        </form>

                    </div>

                </div>



            </div>
            <div class="card-body collapse in">
                <div class="card-block">

                </div>
            </div>
        </div>
    </div>


</div>
@endsection

@section('scripts')
<script src="{{ url('assets/js/jquery3.7.1.js') }}" type="text/javascript"></script>
<script src="{{url('/assets/js/saveV3.js')}}" type="text/javascript"></script>


    <!-- /build-->
<script>




async function formSubmit() {


let error = false;



if ($('#reply_subject').val() == '') {

$('#reply_subject').focus();
Swal.fire({
    icon: 'error',
    text: '{{ __('menu.reply_subject_required') }}'
});

error = true;
return false;
}


if ($('#reply_text').val() == '') {

$('#reply_text').focus();
Swal.fire({
    icon: 'error',
    text: '{{ __('menu.reply_text_required') }}'
});

error = true;
return false;
}


//console.log(error);
 var formData = new FormData(document.getElementById('content-form'));
 //console.log(formData);
 $('#submit_button').prop('disabled',true);
 save(formData, '{{route("admin-message-reply")}}', '', '');

setTimeout(() => {
    $('#submit_button').prop('disabled',true);
     window.open("{{route('admin-messages-detail', $contact['id'])}}", "_self")
}, 3000);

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
