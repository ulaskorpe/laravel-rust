<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Helpers\GeneralHelper;
use App\Models\Comment;
use App\Models\Contact;
use App\Models\Newsletter;
use App\Models\Customer;
use App\Models\WebSite;
use App\Models\CustomerMenu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;
use App\Traits\HttpResponses;
use App\Models\User;
use App\Models\Type;
use App\Models\Media;
use App\Models\Message;
use App\Mail\BannedMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

use Exception;
class AdminController extends Controller
{

  use HttpResponses;

    public function profile(){
        $type = Type::find(3);
      return view("admin_panel.profile",['user'=>Auth::user(),'type'=>$type ]);
    }


    public function messages ( ){
        $type = Type::find(3);
        $messages =Contact::where('id','>',0)->with(['customer', 'website']);
        if(session('website_id')){
            $messages = $messages->where('website_id',session('website_id'));
        }
        if(session('customer_id')){
            $messages = $messages->where('customer_id',session('customer_id'));
        }
        $messages = $messages->orderBy('id','desc')->get();

        return view("admin_panel.messages",['type'=>$type,'selectedLink'=>'messages'
        ,'posts'=>$messages
         ]);
    }

    public function comments ( ){
        $type = Type::find(13);

        return view("admin_panel.comments",['type'=>$type
        ,'posts'=>Comment::with('blog')->where('id','>',0)->orderBy('id','desc')->get()
         ]);
    }

    public function newsletter ( ){
 
        return view("admin_panel.newsletter",[ 'selectedLink'=>'newsletter'
        ,'newsletters'=>Newsletter::where('id','>',0)->orderBy('id','desc')->get()
         ]);
    }

    public function newsletterDelete($id){
        $newsletter = Newsletter::find($id);
        if($newsletter){
            $newsletter->delete();
        }
        return redirect('/admin-panel/newsletter');
    }

    public function contactPost(Request $request){

        //dd($request->all());
        $c = Contact::find($request['id']);
        $c->reply_subject = $request['reply_subject'];
        $c->reply_text = $request['reply_text'];
        $c->save();
       // Log::channel('data_check')->info($c['email']);
           //return   Auth::guard('admin')->check();
          return  $this->success([''],'mesajınız '.$c['email'].' adresine gönderildi' ,200);
      }


      public function messageDelete($id){

        $c = Contact::find($id);
        $c->delete();
        return redirect('/admin-panel/messages/');

    }

    public function commentConfirm($id,$confirm){

        $c = Comment::find($id);
        $c->show_comment= $confirm;
        $c->save();
        return redirect('/admin-panel/comments/');

    }
    public function commentDelete($id){

        $c = Comment::find($id);
        $c->delete();
        return redirect('/admin-panel/comments/');

    }
    public function messageDetail ( $id ){
        $contact = Contact::find($id);
       $contact->update(['is_read'=> 1]);

        return view("admin_panel.message_detail",['contact'=>$contact,
        'selectedLink'=>'messages',
        'type'=> Type::find(3)]);
    }

    private $allowed_array = ['jpg', 'jpeg','png'];

    public function check_old_pw($old_pw){
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);
        
        // $user = Auth::user();
        // $user->password=Hash::make('123123');
        // $user->save();
        $user = User::where('admin_code','=',Session::get('admin_code'))->first();
        if(!Hash::check( $old_pw, $user['password'])){
            return response()->json(__('profile.old_password_wrong'));
        }

        return response()->json("ok");
    }

    public function check_email($email){
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);
        
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $ch = User::where('email','=',$email)->where('id','<>',Auth::id())->first();
            if($ch){
                return response()->json(__('profile.email_in_use'));
            }
        } else {
           return response()->json(__('profile.invalid_email'));
        }
        return response()->json("ok");
    }

    public function check_phone($phone){
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

          $ch = User::where('phone','=',$phone)->where('id','<>',Auth::id())->first();
          if($ch){
              return response()->json(__('profile.phone_in_use'));
          }

      return response()->json("ok");
  }


    public function profile_post(Request $request){
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        // app()->setLocale($locale);
        // \Illuminate\Support\Facades\App::setLocale($locale);
        // config(['app.locale' => $locale]);

        try{
            $user = User::where('admin_code','=',Session::get('admin_code'))->first();

            $user->email= $request['email'];
            $user->name= $request['name'];
            $user->phone_number= $request['phone'];
            
            // Language güncelleme
            if($request->has('language') && in_array($request->language, ['tr', 'en'])){
                $user->language = $request->language;
                // Session'ı da güncelle
                Session::put('selectedLang', strtoupper($request->language));
            }
         
         if($request->hasFile('avatar')){
            $file = $request->file('avatar');


           $ext =  GeneralHelper::findExtension($file->getClientOriginalName());

            if (in_array($ext, $this->allowed_array)) {

                if (!empty($file)) {
                    // Eski Media kaydını sil
                    if(!empty($user['avatar'])){
                        $oldMedia = Media::find($user['avatar']);
                        if($oldMedia) {
                            // Eski dosyaları storage'dan sil
                            Storage::disk('public')->delete('users/' . $oldMedia->name);
                            Storage::disk('public')->delete('users/200' . $oldMedia->name);
                            $oldMedia->delete();
                        }
                    }

                    // Yeni dosya adı oluştur
                    $filename = GeneralHelper::fixName($request['name']) . "_" . date('YmdHis') . "." .$ext;
                    
                    // Dosya bilgilerini move() işleminden ÖNCE al (move sonrası erişilemez)
                    $mimeType = $file->getMimeType();
                    $fileSize = $file->getSize();
                    
                    // Storage klasörünü oluştur
                    $storagePath = storage_path('app/public/users');
                    if (!file_exists($storagePath)) {
                        mkdir($storagePath, 0755, true);
                    }
                    
                    // Dosyayı storage/app/public/users klasörüne kaydet
                    $file->move($storagePath, $filename);
                    
                    // 200px resized versiyonu oluştur
                    $fullPath = $storagePath . '/' . $filename;
                    $resizedImage = Image::make($fullPath)->resize(200, null, function ($constraint) {
                        $constraint->aspectRatio();
                    });
                    $resizedImage->save($storagePath . '/200' . $filename);
                    
                    // Media tablosuna kaydet (storage path ile - public/ prefix'i ile)
                    $localPath = "public/users/" . $filename;
           
           $mediaData = [
            'user_id' => $user->id,
            'customer_id' => $user->customer_id ?? 0,
            'website_id' => 0,
            'post_id' => 0,
            'count' => 0,
            'path' => $localPath,
            'name' => $filename,
            'mime_type' => $mimeType,
            'size' => $fileSize,
           ];
           
                //    appSysLog('media: ','media', $mediaData,1);
                     $media = Media::create($mediaData);
                    
                    // // User'a media_id'yi kaydet
                     $user->avatar = $media->id;
                }
            }
        }

        $user->save();

        return  $this->success([''], __('profile.profile_updated'), 200);
        } catch (Exception $e) {
            // Hatayı logla
            Log::error('Profile-post hatası', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            
            // Detaylı hata mesajı döndür
            $errorMessage = $e->getMessage();
            if (config('app.debug')) {
                $errorMessage .= ' (Dosya: ' . basename($e->getFile()) . ', Satır: ' . $e->getLine() . ')';
            }
            
            return $this->error([''], $errorMessage, 500);
        }




    }

    public function password_post(Request $request){
        appSysLog('info', 'password_post çağrıldı', $request->all(), true);
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');

        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);
        
        // password_new veya password alanını kontrol et
        $newPassword = $request->password_new ?? $request->password;
        
        // Validasyon
        $validator = Validator::make([
            'password_old' => $request->password_old,
            'password' => $newPassword,
            'password_confirm' => $request->password_confirm,
        ], [
            'password_old' => 'required|string',
            'password' => 'required|string|min:8',
            'password_confirm' => 'required|string|same:password',
        ], [
            'password_old.required' => __('profile.enter_old_password'),
            'password.required' => __('profile.enter_password'),
            'password.min' => __('profile.password_min_length'),
            'password_confirm.required' => __('profile.password_confirm_error'),
            'password_confirm.same' => __('profile.password_confirm_error'),
        ]);

        if ($validator->fails()) {
            return $this->error([''], $validator->errors()->first(), 422);
        }
        
        $user = User::find(Auth::id());
        
        if (!$user) {
            return $this->error([''], __('profile.user_not_found'), 404);
        }

        // Eski şifre kontrolü
        if (!Hash::check($request->password_old, $user->password)) {
            return $this->error([''], __('profile.old_password_wrong'), 400);
        }

        // Yeni şifreyi güncelle - SWATController'daki gibi basit yaklaşım
        $user->password = Hash::make($newPassword);
        $user->save();
        
        appSysLog('info', 'password_post şifre güncellendi', [
            'user_id' => $user->id,
            'new_password_length' => strlen($newPassword)
        ], true);

        return $this->success([''], __('profile.password_updated'), 200);
    }

    /**
     * Customer değiştirme
     */
    public function changeCustomer(Request $request){
        $adminUser = Auth::guard('admin')->user();
        $isSudo = $adminUser->role_id == 1;
        
        // Sudo değilse sadece kendi customer_id'sini kullanabilir
        if (!$isSudo) {
            if ($adminUser->customer_id) {
                Session::put('customer_id', $adminUser->customer_id);
            } else {
                Session::forget('customer_id');
            }
            Session::forget('website_id');
            return redirect()->back();
        }
        
        // Sudo ise session'a kaydet
        $customerId = $request->input('customer_id');
        
        if($customerId && $customerId !== '') {
            Session::put('customer_id', $customerId);
            // Customer seçildiğinde website_id'yi sıfırla
            Session::forget('website_id');
        } else {
            Session::forget('customer_id');
            Session::forget('website_id');
        }
        
        return redirect()->back();
    }

    /**
     * Website değiştirme
     */
    public function changeWebsite(Request $request){
        $adminUser = Auth::guard('admin')->user();
        $isSudo = $adminUser->role_id == 1;
        
        // Sudo değilse sadece kendi customer_id'sine ait websites'leri kullanabilir
        if (!$isSudo) {
            $customerId = $adminUser->customer_id;
            if ($customerId) {
                $websiteId = $request->input('website_id');
                // Website'in bu customer'a ait olduğunu kontrol et
                if ($websiteId && $websiteId !== '') {
                    $website = WebSite::where('id', $websiteId)
                        ->where('customer_id', $customerId)
                        ->first();
                    if ($website) {
                        Session::put('website_id', $websiteId);
                    } else {
                        // Geçersiz website_id, ilk website'i seç
                        $firstWebsite = WebSite::where('customer_id', $customerId)
                            ->orderBy('id', 'asc')
                            ->first();
                        if ($firstWebsite) {
                            Session::put('website_id', $firstWebsite->id);
                        }
                    }
                } else {
                    // Boş website_id gönderilirse, ilk website'i seç
                    $firstWebsite = WebSite::where('customer_id', $customerId)
                        ->orderBy('id', 'asc')
                        ->first();
                    if ($firstWebsite) {
                        Session::put('website_id', $firstWebsite->id);
                    }
                }
            }
            return redirect()->back();
        }
        
        // Sudo ise session'a kaydet
        $websiteId = $request->input('website_id');
        
        if($websiteId && $websiteId !== '') {
            Session::put('website_id', $websiteId);
        } else {
            Session::forget('website_id');
        }
        
        return redirect()->back();
    }

    /**
     * Customer autocomplete için API endpoint
     */
    public function customerAutocomplete(Request $request)
    {
        $query = $request->get('q', '');

        $customers = Customer::where('name', 'like', '%' . $query . '%')
            ->orWhere('email', 'like', '%' . $query . '%')
            ->orWhere('customer_code', 'like', '%' . $query . '%')
            ->limit(20)
            ->get();

        $results = $customers->map(function($customer) {
            return [
                'id' => $customer->id,
                'text' => $customer->name . ' (' . $customer->customer_code . ')',
                'name' => $customer->name,
                'code' => $customer->customer_code,
            ];
        });

        return response()->json(['results' => $results]);
    }

    /**
     * Website autocomplete için API endpoint
     */
    public function websiteAutocomplete(Request $request)
    {
        $query = $request->get('q', '');
        $customerId = $request->get('customer_id');

        $websites = WebSite::query();

        // Customer ID varsa filtrele
        if ($customerId) {
            $websites->where('customer_id', $customerId);
        }

        // Arama sorgusu varsa filtrele
        if ($query) {
            $websites->where('domain', 'like', '%' . $query . '%');
        }

        $websites = $websites->limit(20)->get();

        $results = $websites->map(function($website) {
            return [
                'id' => $website->id,
                'text' => $website->domain,
                'domain' => $website->domain,
            ];
        });

        return response()->json(['results' => $results]);
    }

    /**
     * Customer'a ait websites'leri getir (AJAX)
     */
    public function getWebSites($customerId)
    {
        $websites = WebSite::where('customer_id', $customerId)->get();
        
        $results = $websites->map(function($website) {
            return [
                'id' => $website->id,
                'domain' => $website->domain,
            ];
        });

        return response()->json($results);
    }

    /**
     * Customer ve Website'a ait menu count'unu getir (AJAX)
     */
    public function getMenuCount($customerId, $websiteId)
    {
        $recordCount = CustomerMenu::where('customer_id', $customerId)
            ->where('website_id', $websiteId)
            ->count();

        $maxCount = CustomerMenu::where('customer_id', $customerId)
            ->where('website_id', $websiteId)
            ->max('count') ?? 0;

        return response()->json([
            'max_count' => $maxCount,
            'record_count' => $recordCount
        ]);
    }

    public function adminList()
    {
        $customerId = Session::get('customer_id');
        $websiteId = Session::get('website_id');
        
        $query = User::where('role_id', 2);
        
        // Session'daki customer_id ve website_id'ye göre filtreleme
        if ($customerId) {
            $query->where('customer_id', $customerId);
        }
        
        if ($websiteId) {
            $query->where('website_id', $websiteId);
        }
        
        $admins = $query->orderByDesc('id')->get();

        return view('admin_panel.admins.admin_list', [
            'admins' => $admins,
            'type' => Type::find(58),
            'selectedLink' => 'admin-list',
            'selectedCustomerId' => $customerId,
            'selectedWebsiteId' => $websiteId,
        ]);
    }

    public function adminCreate(): View
    {
        return view('admin_panel.admins.admin_form', [
            'admin' => new User(),
            'type' => Type::find(58),
            'formAction' => route('sudo.admin-post'),
            'isEdit' => false,
            'selectedLink' => 'admin-list',
        ]);
    }

    public function adminEdit(User $admin): View
    {
        if ((int) $admin->role_id !== 2) {
            abort(404);
        }

        return view('admin_panel.admins.admin_form', [
            'admin' => $admin,
            'type' => Type::find(58),
            'formAction' => route('sudo.admin-post'),
            'isEdit' => true,
            'selectedLink' => 'admin-list',
        ]);
    }

    public function adminPost(Request $request)
    {
        $adminId = (int) $request->input('id');
        $admin = null;

        if ($adminId > 0) {
            $admin = User::findOrFail($adminId);

            if ((int) $admin->role_id !== 2) {
                abort(404);
            }
        }

        $validator = Validator::make($request->all(), [
            'id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($admin?->id),
            ],
            'phone_number' => ['nullable', 'string', 'max:255'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'banned_until' => ['nullable', 'date'],
        ]);

        if ($validator->fails()) {
            if ($request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $validator->errors()->first(),
                ]);
            }

            return redirect()
                ->back()
                ->withErrors($validator)
                ->withInput();
        }

        $validated = $validator->validated();

        // Yeni admin oluşturuluyorsa şifre oluştur
        $plainPassword = null;
        if (!$adminId) {
            $plainPassword = GeneralHelper::randomPassword(12, 1);
        }

        $admin ??= new User();

        $admin->name = trim($validated['name']);
        $admin->email = strtolower(trim($validated['email']));
        $admin->phone_number = isset($validated['phone_number']) ? trim((string) $validated['phone_number']) : null;
        $admin->role_id = 2;
        
        // Banned until alanını güncelle (edit modunda)
        $oldBannedUntil = $admin->banned_until;
        if ($adminId && $request->has('banned_until')) {
            $admin->banned_until = $request->input('banned_until') ?: null;
        }

        if (!$admin->exists) {
            $admin->admin_code = $this->generateAdminCode();
            $admin->password = Hash::make($plainPassword);
            $admin->email_verified_at = now();
        }

        try {
            $admin->save();

            // Ban durumu değiştiyse email gönder
            if ($adminId && $oldBannedUntil != $admin->banned_until) {
                if ($admin->banned_until && \Carbon\Carbon::parse($admin->banned_until)->isFuture()) {
                    try {
                        Mail::to($admin->email)->send(new BannedMail(
                            $admin->name,
                            $admin->banned_until,
                            true
                        ));
                    } catch (\Exception $mailException) {
                        Log::error('Ban email gönderim hatası: ' . $mailException->getMessage());
                    }
                }
            }

            // Avatar yükleme - IMAGE_SERVER'a gönder
            if ($request->hasFile('avatar')) {
                $file = $request->file('avatar');
                //appSysLog('info', 'adminPost avatar yükleme başladı', $file, true);
                $ext = GeneralHelper::findExtension($file->getClientOriginalName());

                if (in_array($ext, $this->allowed_array)) {
                    if (!empty($file)) {
                        // Eski Media kaydını sil
                        if(!empty($admin->avatar)){
                            $oldMedia = Media::find($admin->avatar);
                            if($oldMedia) {
                                // IMAGE_SERVER'a HTTP DELETE isteği gönder
                                try {
                                    MediaController::deleteFromImageServer($oldMedia->id);
                                } catch (\Exception $e) {
                                    appSysLog('error', 'AdminController adminPost: IMAGE_SERVER eski avatar silme hatası', [
                                        'error' => $e->getMessage(),
                                        'media_id' => $oldMedia->id,
                                        'admin_id' => $admin->id,
                                        'trace' => $e->getTraceAsString(),
                                    ], true);
                                    // Eski avatar silme hatası kritik değil, devam et
                                }
                            }
                        }

                        // IMAGE_SERVER'a yükle
                        try {
                            $uploadResult = MediaController::uploadAdminAvatarToImageServer($file, $admin);
                            
                            // Media kaydı IMAGE_SERVER'da oluşturuldu, media ID'yi al
                            $mediaId = $uploadResult['media']['id'] ?? null;
                            
                            if ($mediaId) {
                                // Admin'e media_id'yi kaydet
                                $admin->avatar = $mediaId;
                                $admin->save();
                            } else {
                                throw new \Exception('Media ID alınamadı');
                            }
                        } catch (\Exception $e) {
                          
                            throw $e;
                        }
                    }
                }
            }
        } catch (Exception $exception) {
           
            
            report($exception);

            $errorMessage = $exception->getMessage();
            if (str_contains($errorMessage, 'IMAGE_SERVER')) {
                $errorMessage = 'Avatar yükleme hatası: ' . $errorMessage;
            }

            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'status' => 'error',
                    'message' => $errorMessage,
                ], 500);
            }
            return redirect()
            ->back()
            ->withErrors(['avatar' => $errorMessage])
            ->withInput();
        }

        $message = $adminId ? __('Yönetici başarıyla güncellendi.') : __('Yönetici başarıyla oluşturuldu.');
        if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'status' => 'success',
                'message' => $message,
            ]);
        }
        return redirect()
            ->route('sudo.admin-list')
            ->with('success', $message);
    }

    public function adminInfoUpdate(Request $request, User $admin): JsonResponse
    {
        if ((int) $admin->role_id !== 2) {
            return response()->json([
                'status' => 'error',
                'message' => 'Geçersiz yönetici.',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($admin->id),
            ],
            'phone_number' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:6'],
            'password_confirm' => ['nullable', 'string', 'min:6', 'same:password'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $validated = $validator->validated();

        $admin->name = trim($validated['name']);
        $admin->email = strtolower(trim($validated['email']));
        $admin->phone_number = isset($validated['phone_number']) ? trim((string) $validated['phone_number']) : null;

        if (!empty($validated['password'])) {
            $admin->password = Hash::make($validated['password']);
        }

        // Avatar yükleme - IMAGE_SERVER'a gönder
        appSysLog('info', 'AdminController adminInfoUpdate - Avatar kontrolü başladı', [
            'hasFile_avatar' => $request->hasFile('avatar'),
            'all_files' => $request->allFiles(),
            'request_keys' => array_keys($request->all()),
        ], true);
        
        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            
            appSysLog('info', 'AdminController adminInfoUpdate - Avatar dosyası bulundu', [
                'file_name' => $file->getClientOriginalName(),
                'file_size' => $file->getSize(),
                'file_mime' => $file->getMimeType(),
                'is_valid' => $file->isValid(),
            ], true);
            
            $ext = GeneralHelper::findExtension($file->getClientOriginalName());
            
            if (in_array($ext, $this->allowed_array)) {
                if (!empty($file) && $file->isValid()) {
                    // Eski Media kaydını sil
                    if(!empty($admin->avatar)){
                        $oldMedia = Media::find($admin->avatar);
                        if($oldMedia) {
                            // IMAGE_SERVER'a HTTP DELETE isteği gönder
                            try {
                                MediaController::deleteFromImageServer($oldMedia->id);
                            } catch (\Exception $e) {
                                appSysLog('error', 'AdminController adminInfoUpdate: IMAGE_SERVER silme hatası', [
                                    'error' => $e->getMessage(),
                                    'media_id' => $oldMedia->id,
                                ], true);
                            }
                        }
                    }

                    // IMAGE_SERVER'a yükle
                    try {
                        appSysLog('info', 'AdminController adminInfoUpdate - IMAGE_SERVER yükleme başlatılıyor', [
                            'admin_id' => $admin->id,
                            'customer_id' => $admin->customer_id,
                        ], true);
                        
                        $uploadResult = MediaController::uploadAdminAvatarToImageServer($file, $admin);
                        
                        appSysLog('info', 'AdminController adminInfoUpdate - IMAGE_SERVER yükleme sonucu', [
                            'upload_result' => $uploadResult,
                        ], true);
                        
                        // Media kaydı IMAGE_SERVER'da oluşturuldu, media ID'yi al
                        $mediaId = $uploadResult['media']['id'] ?? null;
                        
                        if ($mediaId) {
                            // Admin'e media_id'yi kaydet
                            $admin->avatar = $mediaId;
                            appSysLog('info', 'AdminController adminInfoUpdate - Avatar media_id kaydedildi', [
                                'media_id' => $mediaId,
                            ], true);
                        } else {
                            throw new \Exception('Media ID alınamadı');
                        }
                    } catch (\Exception $e) {
                        appSysLog('error', 'AdminController adminInfoUpdate: IMAGE_SERVER avatar yükleme hatası', [
                            'error' => $e->getMessage(),
                            'admin_id' => $admin->id,
                            'file_name' => $file->getClientOriginalName(),
                            'file_size' => $file->getSize(),
                            'trace' => $e->getTraceAsString(),
                        ], true);
                        
                        // Hata mesajını view'a gönder
                        return response()->json([
                            'status' => 'error',
                            'message' => 'Avatar yükleme hatası: ' . $e->getMessage(),
                        ], 500);
                    }
                } else {
                    appSysLog('error', 'AdminController adminInfoUpdate - Dosya geçersiz veya boş', [
                        'file_empty' => empty($file),
                        'file_valid' => $file ? $file->isValid() : false,
                    ], true);
                }
            } else {
                appSysLog('error', 'AdminController adminInfoUpdate - Geçersiz dosya uzantısı', [
                    'ext' => $ext,
                    'allowed_array' => $this->allowed_array,
                ], true);
            }
        } else {
            appSysLog('info', 'AdminController adminInfoUpdate - Avatar dosyası yok', [], true);
        }

        $admin->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Yönetici bilgileri başarıyla güncellendi.',
        ]);
    }

    public function adminBanUpdate(Request $request, User $admin): JsonResponse
    {
        if ((int) $admin->role_id !== 2) {
            return response()->json([
                'status' => 'error',
                'message' => 'Geçersiz yönetici.',
            ], 404);
        }

        $validated = $request->validate([
            'banned_until' => 'nullable|date',
        ]);

        $oldBannedUntil = $admin->banned_until;
        $admin->banned_until = $validated['banned_until'] ?? null;
        $admin->save();

        // Ban durumu değiştiyse email gönder
        if ($oldBannedUntil != $admin->banned_until) {
            try {
                if (!empty($admin->email)) {
                    Mail::to($admin->email)->send(new BannedMail(
                        $admin->name,
                        $admin->banned_until ? \Carbon\Carbon::parse($admin->banned_until)->format('d.m.Y H:i') : 'kaldırıldı'
                    ));
                }
            } catch (\Exception $mailException) {
                Log::error('Ban email gönderim hatası: ' . $mailException->getMessage());
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => $admin->banned_until ? 'Yasaklama durumu güncellendi.' : 'Yasaklama kaldırıldı.',
        ]);
    }

    public function adminSendMessage(Request $request, User $admin)
    {   
        $currentAdmin = Auth::guard('admin')->user();
        
        // Alıcı admin'i kontrol et
        if ((int) $admin->role_id !== 2) {
            $errorMessage = 'Bu yöneticiye mesaj gönderilemez.';
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'status' => 'error',
                    'message' => $errorMessage,
                ], 404);
            }
            return redirect()->back()->with('error', $errorMessage);
        }
       
        $validator = Validator::make($request->all(), [
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string'],
            'system_message' => ['nullable', 'boolean'],
        ]);
        
        if ($validator->fails()) {
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'status' => 'error',
                    'message' => $validator->errors()->first(),
                ], 422);
            }
  
            return redirect()->back()->withErrors($validator);
        }

        try {
            $array = [
                'from_user_id' => $currentAdmin->id,
                'to_user_id' => $admin->id,
                'subject' => $request->subject,
                'message' => $request->message,
                'system_message' => true,
                'is_read' => false,
            ];

            $messageModel = Message::create($array);

            $message = 'Mesaj başarıyla gönderildi.';
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'status' => 'success',
                    'message' => $message,
                ]);
            }
            return redirect()->back()->with('success', $message);
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Bir hata oluştu: ' . $e->getMessage(),
                ], 500);
            }
            return redirect()->back()->with('error', 'Bir hata oluştu: ' . $e->getMessage());
        }
    }

    public function adminDelete(User $admin): RedirectResponse
    {
        if ((int) $admin->role_id !== 2) {
            abort(404);
        }

        if ($admin->id === Auth::guard('admin')->id()) {
            return redirect()
                ->route('sudo.admin-list')
                ->with('error', __('Kendi hesabınızı silemezsiniz.'));
        }

        $admin->delete();

        return redirect()
            ->route('sudo.admin-list')
            ->with('success', __('Yönetici başarıyla silindi.'));
    }

    private function generateAdminCode(): int
    {
        do {
            $token = random_int(100000, 999999);
            $exists = User::where('admin_code', $token)->exists();
        } while ($exists);

        return $token;
    }
}
