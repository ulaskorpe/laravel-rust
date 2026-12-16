<div class="row ml-2">
    <div class="col-md-12">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5>Kullanıcılar</h5>
            <button class="btn btn-sm btn-primary" onclick="openUserModal()">
                <i class="icon-plus"></i> Yeni Kullanıcı Ekle
            </button>
        </div>
        
        @if($customer->users && $customer->users->count() > 0)
            <div class="table-responsive">
                <table id="users-table" class="table table-striped table-bordered">
                    <thead>
                        <tr>
                             
                            <th>Adı Soyadı</th>
                            <th>İletişim Bilgileri</th>
                         
                            <th>Rol</th>
                          
                            <th>#</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($customer->users as $user)
                            <tr>
                               
                                <td>{{ $user->name }}

                                    <br> {{ $user->created_at?->format('d.m.Y H:i') }}
                                </td>
                                <td>{{ $user->email }}


                                    <br>{{ $user->phone_number ?? '-' }}
                                </td>
                                
                                <td>
                                    @if($user->role_id == 2)
                                        <span class="badge badge-primary">Admin</span>
                                    @elseif($user->role_id == 3)
                                        <span class="badge badge-info">Agent</span>
                                    @endif
                                </td>
                                
                                <td>
                                    <button class="btn btn-sm btn-success" onclick="openUserModal({{ $user->id }})" title="Düzenle">
                                        <i class="icon-pencil"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteUser({{ $user->id }})" title="Sil">
                                        <i class="icon-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-muted">Henüz kullanıcı eklenmemiş.</p>
        @endif
    </div>
</div>

<!-- User Create/Update Modal -->
<div class="modal fade" id="userModal" tabindex="-1" aria-labelledby="userModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="userModalLabel">Yeni Kullanıcı Ekle</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="userForm" onsubmit="return false;">
                <div class="modal-body">
                    <input type="hidden" id="user_id" name="user_id" value="">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="user_name">Adı <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="user_name" name="name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="user_email">E-posta <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="user_email" name="email" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="user_phone">Telefon</label>
                                <input type="text" class="form-control" id="user_phone" name="phone_number">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="user_role_id">Rol <span class="text-danger">*</span></label>
                                <select class="form-control" id="user_role_id" name="role_id" required>
                                    <option value="">Seçiniz</option>
                                    <option value="2">Admin</option>
                                    <option value="3">Agent</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="user_admin_code">Admin Kodu</label>
                                <input type="text" class="form-control" id="user_admin_code" name="admin_code" disabled style="background-color: #e9ecef;">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="user_password">Şifre <span class="text-danger" id="password_required">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="user_password" name="password">
                                    <div class="input-group-append">
                                        <button class="btn btn-outline-secondary" type="button" id="generate-password-btn">
                                            <i class="icon-refresh"></i> Oluştur
                                        </button>
                                    </div>
                                </div>
                                <small class="form-text text-muted" id="password_help">Yeni kullanıcı için şifre gerekli.</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="user_password_display">Oluşturulan / Girilen Şifre</label>
                                <input type="text" class="form-control" id="user_password_display" readonly style="background-color: #f8f9fa; font-weight: bold; font-size: 14px;">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-primary" id="userFormSubmitBtn">Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>
