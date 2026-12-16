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
use Illuminate\Support\Facades\Http;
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
        $user = Auth::user();

        // IMAGE_SERVER: get-files yanıtı success=false ise avatar kaydını temizle
        if ($user && !empty($user->avatar) && is_numeric($user->avatar)) {
            $imageServer = config('app.image_server') ?: env('IMAGE_SERVER');
            $imageServer = $imageServer ? rtrim($imageServer, '/') : '';
            if ($imageServer !== '') {
                $url = $imageServer . '/get-files/' . $user->avatar;
                $queryParams = [];
                if (env('IMAGE_SERVER_TOKEN')) {
                    $queryParams['token'] = env('IMAGE_SERVER_TOKEN');
                }
                if (!empty($queryParams)) {
                    $url .= '?' . http_build_query($queryParams);
                }
                try {
                    $response = Http::timeout(10)
                        ->withHeaders(['Accept' => 'application/json, */*'])
                        ->get($url);
                    $body = trim($response->body());
                    if ($body !== '' && $body[0] === '{') {
                        $data = json_decode($body, true);
                        if (is_array($data) && array_key_exists('success', $data) && $data['success'] === false) {
                            if (!env('DEMO_MODE')) {
                                $user->avatar = 0;
                                $user->save();
                            }
                            $user->refresh();
                        }
                    }
                } catch (\Throwable $e) {
                    Log::warning('profile: IMAGE_SERVER avatar doğrulama hatası: ' . $e->getMessage());
                }
            }
        }

        return view('admin_panel.profile', ['user' => $user, 'type' => $type]);
    }

// contact messages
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
 

    public function contactPost(Request $request){

        $request->validate([
            'id' => 'required|exists:contacts,id',
            'reply_subject' => 'nullable|string|max:255',
            'reply_text' => 'nullable|string',
        ], [], [
            'id' => __('messages.contact'),
            'reply_subject' => __('messages.reply_subject'),
            'reply_text' => __('messages.reply_text'),
        ]);

        // DEMO_MODE: create/update yapılmaz, sadece success dön (DB okuma yok)
        if (env('DEMO_MODE')) {
            return $this->success([''], __('messages.reply_sent'), 200);
        }

        $c = Contact::findOrFail($request['id']);
        $c->reply_subject = $request['reply_subject'];
        $c->reply_text = $request['reply_text'];
        $c->save();

        return $this->success([''], __('messages.reply_sent_to', ['email' => $c->email]), 200);
      }


      public function messageDelete($id){
        if (!env('DEMO_MODE')) {
            $c = Contact::find($id);
            if ($c) {
                $c->delete();
            }
        }
        if (env('DEMO_MODE')) {
            return redirect('/messages/')->with('success', __('admin.demo_success'));
        }
        return redirect('/messages/');
    }

// contact messages
    public function commentConfirm($id,$confirm){

        if (!env('DEMO_MODE')) {
            $c = Comment::find($id);
            if ($c) {
                $c->show_comment= $confirm;
                $c->save();
            }
        }
        return redirect('/comments/');

    }
    public function commentDelete($id){

        if (!env('DEMO_MODE')) {
            $c = Comment::find($id);
            if ($c) {
                $c->delete();
            }
        }
        if (env('DEMO_MODE')) {
            return redirect('/comments/')->with('success', __('admin.demo_success'));
        }
        return redirect('/comments/');
    }
    public function messageDetail ($id){

        $contact = Contact::findOrFail($id);

        // DEMO_MODE: is_read güncellemesi yapılmaz (readme: create/update/delete çalışmasın)
        if (!env('DEMO_MODE')) {
            $contact->update(['is_read' => 1]);
        }

        return view("admin_panel.message_detail", [
            'contact' => $contact,
            'selectedLink' => 'messages',
            'type' => Type::find(3),
        ]);
    }

    /**
     * Contact mesajını okundu işaretle (modal açıldığında AJAX ile çağrılır, customer_id kontrolü yapılır)
     */
    public function contactMarkRead($id): JsonResponse
    {
        $customerId = Session::get('customer_id');
        $contact = Contact::where('id', $id)->where('customer_id', $customerId)->first();
        if (!$contact) {
            return response()->json(['status' => 'error', 'message' => __('admin.unauthorized_or_not_found')], 404);
        }
        if (!env('DEMO_MODE')) {
            $contact->update(['is_read' => 1]);
        }
        return response()->json(['status' => 'success']);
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
        return response()->json('ok');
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

      return response()->json('ok');
  }


    public function profile_post(Request $request){
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        // app()->setLocale($locale);
        // \Illuminate\Support\Facades\App::setLocale($locale);
        // config(['app.locale' => $locale]);

        try{
            if(!env('DEMO_MODE'))  {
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
                            // IMAGE_SERVER'a HTTP DELETE isteği gönder
                            try {
                                MediaController::deleteFromImageServer($oldMedia->id);
                            } catch (\Exception $e) {
                                appSysLog('error', 'AdminController profile_post: IMAGE_SERVER eski avatar silme hatası', [
                                    'error' => $e->getMessage(),
                                    'media_id' => $oldMedia->id,
                                    'user_id' => $user->id,
                                    'trace' => $e->getTraceAsString(),
                                ], true);
                                // Eski avatar silme hatası kritik değil, devam et
                            }
                        }
                    }

                    // IMAGE_SERVER'a yükle
                    try {
                        $uploadResult = MediaController::uploadUserAvatarToImageServer($file, $user);
                        
                        // Media kaydı IMAGE_SERVER'da oluşturuldu, media ID'yi al
                        $mediaId = $uploadResult['media']['id'] ?? null;
                        
                        if ($mediaId) {
                            // User'a media_id'yi kaydet
                            $user->avatar = $mediaId;
                        } else {
                            throw new \Exception('Media ID alınamadı');
                        }
                    } catch (\Exception $e) {
                        appSysLog('error', 'AdminController profile_post: IMAGE_SERVER avatar yükleme hatası', [
                            'error' => $e->getMessage(),
                            'user_id' => $user->id,
                            'trace' => $e->getTraceAsString(),
                        ], true);
                        throw $e;
                    }
                }
            }
              }

        $user->save();
            }// DEMO_MODE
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
                $errorMessage .= __('profile.debug_file_line', ['file' => basename($e->getFile()), 'line' => $e->getLine()]);
            }
            
            return $this->error([''], $errorMessage, 500);
        }




    }

    public function password_post(Request $request){
       // appSysLog('info', 'password_post çağrıldı', $request->all(), true);
        // Dil ayarını kontrol et
        // $locale = Session::get('admin_locale', 'tr');

        // app()->setLocale($locale);
        // \Illuminate\Support\Facades\App::setLocale($locale);
        // config(['app.locale' => $locale]);
        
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
         if (!env('DEMO_MODE')) {
        $user = User::find(Auth::id());
        
        if (!$user) {
            return $this->error([''], __('profile.user_not_found'), 404);
        }

        // Eski şifre kontrolü
        if (!Hash::check($request->password_old, $user->password)) {
            return $this->error([''], __('profile.old_password_wrong'), 400);
        }

       if(!env('DEMO_MODE')) {
        // Yeni şifreyi güncelle - SWATController'daki gibi basit yaklaşım
        $user->password = Hash::make($newPassword);
        $user->save();
       }

        // appSysLog('info', 'password_post şifre güncellendi', [
        //     'user_id' => $user->id,
        //     'new_password_length' => strlen($newPassword)
        // ], true);
        }

        return $this->success([''], __('profile.password_updated'), 200);
    }

    /**
     * Customer değiştirme
     */
    public function changeCustomer(Request $request){
        if (!env('DEMO_MODE')) {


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
        if(!env('DEMO_MODE')) {
        if($customerId && $customerId !== '') {
            Session::put('customer_id', $customerId);
            // Customer seçildiğinde website_id'yi sıfırla
            Session::forget('website_id');
        } else {
            Session::forget('customer_id');
            Session::forget('website_id');
        }
        }
    }else{
        Session::forget('customer_id');
        Session::put('customer_id', 7);
        Session::put('website_id', 7);
    }
        return redirect()->back();
    }

    /**
     * Website değiştirme
     */
    public function changeWebsite(Request $request){
        if (env('DEMO_MODE')) {
            return redirect()->back()->with('success', __('admin.demo_success'));
        }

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
        
        $query = User::where('role_id', 2)->where('id', '!=', auth()->user()->id);
        
        // Session'daki customer_id ve website_id'ye göre filtreleme
        if ($customerId) {
            $query->where('customer_id', $customerId);
        }
        
        if ($websiteId) {
         //   $query->where('website_id', $websiteId);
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

    public function adminEdit(User $admin) 
    {


      
        if ((int) $admin->role_id !== 2 || $admin->customer_id != Session::get('customer_id')) {
            abort(404);
        }
      //  return $admin;
        return view('admin_panel.admins.admin_form', [
            'admin' => $admin,
            'type' => Type::find(58),
            'formAction' => route('sudo.admin-post'),
            'isEdit' => true,
            'selectedLink' => 'admin-list',
        ]);
    }

    public function adminPasswordUpdate(Request $request, User $admin): JsonResponse
    {
        if ((int) $admin->role_id !== 2) {
            return response()->json([
                'status' => 'error',
                'message' => __('admins.invalid_admin'),
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'password' => ['required', 'string', 'min:6'],
            'password_confirm' => ['required', 'string', 'min:6', 'same:password'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        try {
            if (!env('DEMO_MODE')) {
            $admin->password = Hash::make((string) $request->input('password'));
            $admin->save();
            }

            return response()->json([
                'status' => 'success',
                'message' => __('admins.password_updated'),
            ]);
        } catch (\Exception $exception) {
            report($exception);

            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 500);
        }
    }

    public function adminPost(Request $request)
    {
        $adminId = (int) $request->input('id');
        $admin = null;

        if ($adminId > 0) {
            $admin = User::findOrFail($adminId);

            if ((int) $admin->role_id !== 2 || $admin->customer_id != Session::get('customer_id')) {
                abort(404);
            }
        }

        $rules = [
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
        ];

        // Yeni admin oluşturuluyorsa şifre zorunlu (en az 6 karakter)
        if (!$adminId) {
            $rules['password'] = ['required', 'string', 'min:6'];
        }

        $validator = Validator::make($request->all(), $rules);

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

        // DEMO_MODE: gerçek create/update yapma, sadece success dön
        if (env('DEMO_MODE')) {
            $message = $adminId ? __('admins.admin_updated') : __('admins.admin_created');
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json(['status' => 'success', 'message' => $message]);
            }
            return redirect()->route('sudo.admin-list')->with('success', $message);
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
            $admin->password = Hash::make((string) $validated['password']);
            $admin->email_verified_at = now();
            // Yeni admin için customer_id session'dan alınır
            $admin->customer_id = Session::get('customer_id');
        }

        try {
            if (!env('DEMO_MODE')) {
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
                            $uploadResult = MediaController::uploadUserAvatarToImageServer($file, $admin);
                            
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
            }
        } catch (Exception $exception) {
           
            
            report($exception);

            $errorMessage = $exception->getMessage();
            if (str_contains($errorMessage, 'IMAGE_SERVER')) {
                $errorMessage = __('admins.avatar_upload_error', ['message' => $errorMessage]);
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

        $message = $adminId ? __('admins.admin_updated') : __('admins.admin_created');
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
        if ((int) $admin->role_id !== 2 || $admin->customer_id != Session::get('customer_id')) {
            return response()->json([
                'status' => 'error',
                'message' => __('admins.invalid_admin'),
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

        // Avatar yükleme - IMAGE_SERVER'a gönder (DEMO_MODE'da atlanır)
        if (!env('DEMO_MODE')) {
        // appSysLog('info', 'AdminController adminInfoUpdate - Avatar kontrolü başladı', [
        //     'hasFile_avatar' => $request->hasFile('avatar'),
        //     'all_files' => $request->allFiles(),
        //     'request_keys' => array_keys($request->all()),
        // ], true);
        
        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            
            // appSysLog('info', 'AdminController adminInfoUpdate - Avatar dosyası bulundu', [
            //     'file_name' => $file->getClientOriginalName(),
            //     'file_size' => $file->getSize(),
            //     'file_mime' => $file->getMimeType(),
            //     'is_valid' => $file->isValid(),
            // ], true);
            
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
          
                        $uploadResult = MediaController::uploadUserAvatarToImageServer($file, $admin);
                        
                
                        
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
                            'message' => __('admins.avatar_upload_error', ['message' => $e->getMessage()]),
                        ], 500);
                    }
     
                }
  
            }
        } else {
            appSysLog('info', 'AdminController adminInfoUpdate - Avatar dosyası yok', [], true);
        }

       
        $admin->save();
      
        }

        return response()->json([
            'status' => 'success',
            'message' => __('admins.info_updated'),
        ]);
    }

    public function adminBanUpdate(Request $request, User $admin): JsonResponse
    {
        if ((int) $admin->role_id !== 2 || $admin->customer_id != Session::get('customer_id')) {
            return response()->json([
                'status' => 'error',
                'message' => __('admins.invalid_admin'),
            ], 404);
        }

        $validated = $request->validate([
            'banned_until' => 'nullable|date',
        ]);

        $oldBannedUntil = $admin->banned_until;
        $admin->banned_until = $validated['banned_until'] ?? null;
        if (!env('DEMO_MODE')) {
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
        }

        return response()->json([
            'status' => 'success',
            'message' => $admin->banned_until ? __('admins.ban_updated') : __('admins.ban_removed'),
        ]);
    }

    public function adminSendMessage(Request $request, User $admin)
    {   
        $currentAdmin = Auth::guard('admin')->user();
        
        // Alıcı admin'i kontrol et
        if ((int) $admin->role_id !== 2) {
            $errorMessage = __('admins.cannot_send_message');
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
            if (!env('DEMO_MODE')) {
             

            Message::create([
                'from_user_id' => $currentAdmin->id,
                'to_user_id' => $admin->id,
                'subject' => $request->subject,
                'message' => $request->message,
                'system_message' => true,
                'is_read' => null,
            ]);
            }
            $message = __('admins.message_sent');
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
                ->with('error', __('admins.cannot_delete_self'));
        }

        if (!env('DEMO_MODE')) {
        $admin->delete();
        }

        return redirect()
            ->route('sudo.admin-list')
            ->with('success', __('admins.admin_deleted'));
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
