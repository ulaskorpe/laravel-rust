@extends('admin_panel.main_layout')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h3 class="mb-0">Yeni Servis Ekle</h3>
            </div>
            <div class="card-body collapse in">
                <div class="card-block">
                    @if(session('error'))
                        <div class="alert alert-danger" role="alert">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form class="form" id="service-form" action="{{ route('services.store') }}" method="post" enctype="multipart/form-data">
                        @csrf
                        <div class="form-body">
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="name">Adı <span class="text-danger">*</span></label>
                                        <input type="text" id="name" name="name" class="form-control" required>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="description">Açıklama <span class="text-danger">*</span></label>
                                        <textarea id="description" name="description" class="form-control" rows="4" required></textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <h5 class="mb-3">Çoklu Dil Desteği</h5>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-header">
                                            <h6 class="mb-0">Türkçe (TR)</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="form-group">
                                                <label for="lang_data_tr_name">Adı</label>
                                                <input type="text" id="lang_data_tr_name" name="lang_data[tr][name]" class="form-control">
                                            </div>
                                            <div class="form-group">
                                                <label for="lang_data_tr_description">Açıklama</label>
                                                <textarea id="lang_data_tr_description" name="lang_data[tr][description]" class="form-control" rows="3"></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-header">
                                            <h6 class="mb-0">İngilizce (EN)</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="form-group">
                                                <label for="lang_data_en_name">Adı</label>
                                                <input type="text" id="lang_data_en_name" name="lang_data[en][name]" class="form-control">
                                            </div>
                                            <div class="form-group">
                                                <label for="lang_data_en_description">Açıklama</label>
                                                <textarea id="lang_data_en_description" name="lang_data[en][description]" class="form-control" rows="3"></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="price">Fiyat <span class="text-danger">*</span></label>
                                        <input type="text" id="price" name="price" class="form-control" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="image">Resim</label>
                                        <input type="file" id="image" name="image" class="form-control" accept="image/*">
                                        <small class="form-text text-muted">jpg, jpeg, png veya gif formatında bir görsel yükleyebilirsiniz.</small>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group" id="preview_pic" style="display: none;">
                                        <label>Önizleme</label>
                                        <div class="input-group">
                                            <img id="previewImage" style="max-height:200px" src="#" alt="Preview Image">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-actions right">
                            <a href="{{ route('services.index') }}" class="btn btn-warning">
                                <i class="icon-cross2"></i> İptal
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="icon-check2"></i> Kaydet
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ url('assets/js/jquery3.7.1.js') }}" type="text/javascript"></script>
<script src="{{ url('assets/js/sweetalert2@11.js') }}" type="text/javascript"></script>
<script>
    document.getElementById('image').addEventListener('change', function(event) {
        const file = event.target.files[0];
        const reader = new FileReader();

        reader.onload = function(e) {
            document.getElementById('previewImage').src = e.target.result;
            document.getElementById('preview_pic').style.display = 'block';
        };

        if (file) {
            reader.readAsDataURL(file);
        }
    });

    // Ana form alanları değiştiğinde lang_data'yı otomatik doldur
    document.getElementById('name').addEventListener('input', function() {
        if (!document.getElementById('lang_data_tr_name').value) {
            document.getElementById('lang_data_tr_name').value = this.value;
        }
        if (!document.getElementById('lang_data_en_name').value) {
            document.getElementById('lang_data_en_name').value = this.value;
        }
    });

    document.getElementById('description').addEventListener('input', function() {
        if (!document.getElementById('lang_data_tr_description').value) {
            document.getElementById('lang_data_tr_description').value = this.value;
        }
        if (!document.getElementById('lang_data_en_description').value) {
            document.getElementById('lang_data_en_description').value = this.value;
        }
    });

    document.getElementById('service-form').addEventListener('submit', function(e) {
        var name = document.getElementById('name').value.trim();
        var description = document.getElementById('description').value.trim();
        var price = document.getElementById('price').value.trim();

        if (!name) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                text: 'Adı alanı zorunludur'
            });
            return false;
        }

        if (!description) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                text: 'Açıklama alanı zorunludur'
            });
            return false;
        }

        if (!price) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                text: 'Fiyat alanı zorunludur'
            });
            return false;
        }

        // Eğer lang_data boşsa, ana form değerlerini kullan
        if (!document.getElementById('lang_data_tr_name').value) {
            document.getElementById('lang_data_tr_name').value = name;
        }
        if (!document.getElementById('lang_data_en_name').value) {
            document.getElementById('lang_data_en_name').value = name;
        }
        if (!document.getElementById('lang_data_tr_description').value) {
            document.getElementById('lang_data_tr_description').value = description;
        }
        if (!document.getElementById('lang_data_en_description').value) {
            document.getElementById('lang_data_en_description').value = description;
        }
    });
</script>
@endsection

