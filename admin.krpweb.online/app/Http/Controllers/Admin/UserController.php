<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Keyword;
use App\Models\Type;
use App\Models\User;
use App\Models\UserSetting;
use App\Models\UserAddress;
use App\Models\City;
use App\Models\Town;
use App\Models\District;
use App\Models\Neighborhood;
use App\Models\Message;
use App\Models\Customer;
use App\Models\WebSite;
use App\Mail\BannedMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Intervention\Image\Facades\Image;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;
class UserController extends Controller
{
    public function index(): View
    {
        $customerId = Session::get('customer_id');
        $websiteId = Session::get('website_id');

        $query = User::where('role_id', 4);

        // Session'daki customer_id ve website_id'ye göre filtreleme
        if ($customerId) {
            $query->where('customer_id', $customerId);
        }

        if ($websiteId) {
            $query->where('website_id', $websiteId);
        }

        $users = $query->orderByDesc('id')->get();

        return view('admin_panel.users.user_list', [
            'users' => $users,
            'type' => $this->menuType(),
            'selectedLink' => 'users',
            'selectedCustomerId' => $customerId,
            'selectedWebsiteId' => $websiteId,
        ]);
    }

    public function create(): View
    {
        $selectedCustomerId = Session::get('customer_id');
        $selectedWebsiteId = Session::get('website_id');
        
        $customers = Customer::orderBy('name')->get();
        $websites = [];
        
        if ($selectedCustomerId) {
            $websites = WebSite::where('customer_id', $selectedCustomerId)->orderBy('domain')->get();
        }
        
        return view('admin_panel.users.user_form', [
            'user' => new User(['role_id' => 4]),
            'type' => $this->menuType(),
            'formAction' => route('Users.store'),
            'isEdit' => false,
            'userSettings' => new UserSetting(),
            'allKeywords' => Keyword::where('customer_id', $selectedCustomerId ?? 0)->orderBy('name')->get(),
            'selectedKeywords' => [],
            'addresses' => collect(),
            'selectedLink' => 'users',
            'customers' => $customers,
            'websites' => $websites,
            'selectedCustomerId' => $selectedCustomerId,
            'selectedWebsiteId' => $selectedWebsiteId,
        ]);
    }

    public function store(Request $request)
    {
        return $this->upsertUser($request, new User());
    }

    public function edit(User $User): View
    {
        if ((int) $User->role_id !== 4) {
            abort(404);
        }

        $User->loadMissing([
            'settings',
            'addreses.city',
            'addreses.town',
            'addreses.district',
            'addreses.neighborhood',
            'keywords',
        ]);

        $selectedCustomerId = $User->customer_id;
        $selectedWebsiteId = $User->website_id;
        
        $customers = Customer::orderBy('name')->get();
        $websites = [];
        
        if ($selectedCustomerId) {
            $websites = WebSite::where('customer_id', $selectedCustomerId)->orderBy('domain')->get();
        }
        
        return view('admin_panel.users.user_form', [
            'user' => $User,
            'type' => $this->menuType(),
            'formAction' => route('Users.update', $User),
            'isEdit' => true,
            'userSettings' => $User->settings ?? new UserSetting(),
            'allKeywords' => Keyword::where('customer_id', $User->customer_id ?? 0)->orderBy('name')->get(),
            'selectedKeywords' => $User->keywords->pluck('id')->all(),
            'addresses' => $User->addreses,
            'selectedLink' => 'users',
            'customers' => $customers,
            'websites' => $websites,
            'selectedCustomerId' => $selectedCustomerId,
            'selectedWebsiteId' => $selectedWebsiteId,
        ]);
    }

    public function update(Request $request, User $User)
    {
       // appSysLog('info','update',['request'=>$request->all(),'User'=>$User]);
        if ((int) $User->role_id !== 4) {
            abort(404);
        }
        $this->ensureSameCustomer($User);

        return $this->upsertUser($request, $User);
    }

    public function destroy(User $User)
    {
        if ((int) $User->role_id !== 4) {
            abort(404);
        }
        $this->ensureSameCustomer($User);

        if (!env('DEMO_MODE')) {
            $User->delete();
        }

        return redirect()
            ->route('Users.index')
            ->with('success', __('users.user_deleted'));
    }

    private function upsertUser(Request $request, User $user)
    {
        $validationRules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'username' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'phone_number' => ['nullable', 'string', 'max:255'],
            'about' => ['nullable', 'string'],
            'password' => [$user->exists ? 'nullable' : 'required', 'string', 'min:6'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'keywords' => ['nullable', 'array'],
            'keywords.*' => ['integer', 'exists:keywords,id'],
            'settings.receive_messages' => ['nullable', 'boolean'],
            'settings.friendship_allow' => ['nullable', 'boolean'],
            'settings.receive_emails' => ['nullable', 'boolean'],
            'settings.bid_inform' => ['nullable', 'boolean'],
        ];
        
        // Create modunda website_id zorunlu; customer_id her zaman session'dan alınır
        if (!$user->exists) {
            $validationRules['website_id'] = ['required', 'integer', 'exists:web_sites,id'];
        }
        
        $validator = Validator::make($request->all(), $validationRules);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
            ]);
        }

        $validated = $validator->validated();

        // DEMO_MODE: gerçek create/update yapma, sadece success dön
        if (env('DEMO_MODE')) {
            return response()->json([
                'status' => 'success',
                'message' => $user->exists ? __('users.user_updated') : __('users.user_created'),
            ]);
        }

        // Request'e user_id ekle (createUserAvatar için)
        $request->merge([
            'user_id' => auth()->check() ? auth()->user()->id : 0,
        ]);

        $user->name = trim($validated['name']);
        $user->email = strtolower(trim($validated['email']));
        $user->username = $validated['username'] ?? null;
        $user->phone_number = $validated['phone_number'] ?? null;
        $user->about = $validated['about'] ?? null;
        $user->role_id = 4;
        
        // Create modunda customer_id session'dan, website_id request'ten
        if (!$user->exists) {
            $user->customer_id = Session::get('customer_id');
            $user->website_id = $validated['website_id'];
        } else {
            // Update modunda mevcut değerleri koru
            $user->customer_id = $user->customer_id ?? Session::get('customer_id');
            $user->website_id = $user->website_id ?? Session::get('website_id');
        }
        
        // Request merge'e de ekle (createUserAvatar için)
        $request->merge([
            'customer_id' => $user->customer_id,
            'website_id' => $user->website_id
        ]);

        // banned_until alanını güncelle
        $oldBannedUntil = $user->banned_until;
        if ($request->has('banned_until')) {
            $user->banned_until = !empty($request->input('banned_until'))
                ? \Carbon\Carbon::parse($request->input('banned_until'))
                : null;
        }

        if (!$user->exists) {
            $user->email_verified_at = now();
            // user_code alanı bu veritabanında yok; atama yapılmıyor
        }

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        // Ban durumu değiştiyse email gönder
        if ($user->wasRecentlyCreated || $oldBannedUntil != $user->banned_until) {
            if ($user->banned_until && \Carbon\Carbon::parse($user->banned_until)->isFuture()) {
                try {
                    // Mail::to($user->email)->send(new BannedMail(
                    //     $user->name,
                    //     $user->banned_until,
                    //     false
                    // ));
                } catch (\Exception $mailException) {
                    Log::error('Ban email gönderim hatası: ' . $mailException->getMessage());
                }
            }
        }

        if ($request->hasFile('avatar')) {
            // Eski Media kaydını sil (eğer varsa)
            if (!empty($user->avatar)) {
                $oldMedia = \App\Models\Media::find($user->avatar);
                if ($oldMedia) {
                    // IMAGE_SERVER'dan sil
                    try {
                        \App\Http\Controllers\MediaController::deleteFromImageServer($oldMedia->id);
                    } catch (\Exception $e) {
                        Log::error('Eski avatar silme hatası: ' . $e->getMessage());
                    }
                    $oldMedia->delete();
                }
            }

            // Image server'a yükle (CategoryServices::create_icon benzeri)
            $avatarMediaId = $this->createUserAvatar($request, $user->id);
            appSysLog('info','avatarMediaId',['avatarMediaId'=>$avatarMediaId,'user_id'=>$user->id]);
            if ($avatarMediaId) {
                $user->avatar = $avatarMediaId;
                $user->save(); // Avatar Media ID'sini kaydet
            } else {
                return response()->json([
                    'status' => 'error',
                    'message' => __('users.avatar_upload_error')
                ], 500);
            }
        }

        $settingsData = [
            'receive_messages' => $request->boolean('settings.receive_messages'),
            'friendship_allow' => $request->boolean('settings.friendship_allow'),
            'receive_emails' => $request->boolean('settings.receive_emails'),
            'bid_inform' => $request->boolean('settings.bid_inform'),
        ];

        $user->settings()->updateOrCreate(
            ['user_id' => $user->id],
            $settingsData
        );

        $user->keywords()->sync($validated['keywords'] ?? []);

        $message = $user->wasRecentlyCreated
            ? __('users.user_created')
            : __('users.user_updated');

        return response()->json([
            'status' => 'success',
            'message' => $message,
        ]);
    }

    private function menuType(): object
    {
        $type = Type::find(58);

        if ($type) {
            $type->active = 'users';

            return $type;
        }

        return (object) ['active' => 'users'];
    }

    /**
     * Giriş yapan admin, farklı customer_id'ye sahip user ile işlem yapamamalı / görüntüleyememeli.
     * Session'da customer_id varsa ve User'ın customer_id'si farklıysa 403 döner.
     */
    private function ensureSameCustomer(User $User): void
    {
        $sessionCustomerId = Session::get('customer_id');
        if ($sessionCustomerId !== null && (int) $sessionCustomerId !== (int) $User->customer_id) {
            abort(403, __('users.customer_access_denied'));
        }
    }

    // Settings güncelleme metodu
    public function settingsUpdate(Request $request, User $User): JsonResponse
    {
        if ((int) $User->role_id !== 4) {
            return response()->json([
                'status' => 'error',
                'message' => __('users.invalid_user'),
            ], 404);
        }
        $this->ensureSameCustomer($User);

        $settingsData = [
            'receive_messages' => $request->boolean('settings.receive_messages'),
            'friendship_allow' => $request->boolean('settings.friendship_allow'),
            'receive_emails' => $request->boolean('settings.receive_emails'),
            'bid_inform' => $request->boolean('settings.bid_inform'),
        ];

        if (!env('DEMO_MODE')) {
            $User->settings()->updateOrCreate(
                ['user_id' => $User->id],
                $settingsData
            );
        }

        return response()->json([
            'status' => 'success',
            'message' => __('users.settings_updated'),
        ]);
    }

    // Keywords güncelleme metodu
    public function keywordsUpdate(Request $request, User $User): JsonResponse
    {
        if ((int) $User->role_id !== 4) {
            return response()->json([
                'status' => 'error',
                'message' => __('users.invalid_user'),
            ], 404);
        }
        $this->ensureSameCustomer($User);

        $validated = $request->validate([
            'keywords' => 'nullable|array',
            'keywords.*' => 'exists:keywords,id',
        ]);

        if (!env('DEMO_MODE')) {
            $User->keywords()->sync($validated['keywords'] ?? []);
        }

        return response()->json([
            'status' => 'success',
            'message' => __('users.keywords_updated'),
        ]);
    }

    // Ban güncelleme metodu
    public function banUpdate(Request $request, User $User): JsonResponse
    {
        if ((int) $User->role_id !== 4) {
            return response()->json([
                'status' => 'error',
                'message' => __('users.invalid_user'),
            ], 404);
        }
        $this->ensureSameCustomer($User);

        $validated = $request->validate([
            'banned_until' => 'nullable|date',
        ]);

        $oldBannedUntil = $User->banned_until;
        if (!env('DEMO_MODE')) {
            $User->banned_until = $validated['banned_until'] ?? null;
            $User->save();

            // Ban durumu değiştiyse email gönder
            if ($oldBannedUntil != $User->banned_until) {
                try {
                    if (!empty($User->email)) {
                        Mail::to($User->email)->send(new BannedMail(
                            $User->name,
                            $User->banned_until ? \Carbon\Carbon::parse($User->banned_until)->format('d.m.Y H:i') : 'kaldırıldı'
                        ));
                    }
                } catch (\Exception $mailException) {
                    Log::error('Ban email gönderim hatası: ' . $mailException->getMessage());
                }
            }
            return response()->json([
                'status' => 'success',
                'message' => $User->banned_until ? __('users.ban_updated') : __('users.ban_removed'),
            ]);
        }else{
            return response()->json([
                'status' => 'success',
                'message' =>  __('users.ban_updated')  ,
            ]);
        }

      
    }

    // Adres yönetimi metodları
    public function addressForm(User $User, $addressId = 0): View
    {
        if ((int) $User->role_id !== 4) {
            abort(404);
        }
        $this->ensureSameCustomer($User);

        $addressId = (int) $addressId;
        $address = null;
        $cities = City::orderBy('name')->get();

        if ($addressId > 0) {
            $address = UserAddress::where('user_id', $User->id)->where('id', $addressId)->first();
            if (!$address) {
                abort(404);
            }
        }

        return view('admin_panel.users.address_form', [
            'user' => $User,
            'address' => $address,
            'cities' => $cities,
            'type' => $this->menuType(),
            'selectedLink' => 'users',
        ]);
    }

    public function addressStore(Request $request, User $User)
    {
        if ((int) $User->role_id !== 4) {
            abort(404);
        }
        $this->ensureSameCustomer($User);

        $validator = Validator::make($request->all(), [
            'address_id' => ['nullable', 'integer'],
            'address_name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'string', 'in:home,work,other'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'town_id' => ['required', 'integer', 'exists:towns,id'],
            'district_id' => ['required', 'integer', 'exists:districts,id'],
            'neighborhood_id' => ['required', 'integer', 'exists:neighborhoods,id'],
            'address_text' => ['required', 'string', 'max:255'],
            'selected' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
            ]);
        }

        try {
            $addressId = (int) $request->input('address_id', 0);
            $count = UserAddress::where('user_id', $User->id)->count();

            if ($addressId > 0) {
                $address = UserAddress::where('user_id', $User->id)->where('id', $addressId)->first();
                if (!$address) {
                    return response()->json([
                        'status' => 'error',
                        'message' => __('users.address_not_found'),
                    ]);
                }
                $msg = __('users.address_updated');
            } else {
                $address = new UserAddress();
                $address->user_id = $User->id;
                $msg = __('users.address_added');
            }

            $address->name = $request->input('address_name');
            $address->type = $request->input('type');
            $address->city_id = $request->input('city_id');
            $address->town_id = $request->input('town_id');
            $address->district_id = $request->input('district_id');
            $address->neighborhood_id = $request->input('neighborhood_id');
            $address->address = $request->input('address_text');

            if ($count == 0) {
                $address->selected = 1;
            } else {
                $address->selected = $request->boolean('selected') ? 1 : 0;
            }

            if (!env('DEMO_MODE')) {
                $address->save();

                if ($request->boolean('selected')) {
                    UserAddress::where('user_id', $User->id)
                        ->where('id', '<>', $address->id)
                        ->update(['selected' => 0]);
                }
            }

            return response()->json([
                'status' => 'success',
                'message' => $msg,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => __('users.error_occurred', ['error' => $e->getMessage()]),
            ]);
        }
    }

    public function addressDelete(User $User, $addressId)
    {
        if ((int) $User->role_id !== 4) {
            abort(404);
        }
        $this->ensureSameCustomer($User);

        $address = UserAddress::where('user_id', $User->id)->where('id', $addressId)->first();

        if (!$address) {
            return response()->json([
                'status' => 'error',
                'message' => __('users.address_not_found'),
            ]);
        }

        try {
            if (!env('DEMO_MODE')) {
                if ($address->selected) {
                    $newPrimary = UserAddress::where('user_id', $User->id)
                        ->where('id', '<>', $address->id)
                        ->first();

                    if ($newPrimary) {
                        $newPrimary->selected = 1;
                        $newPrimary->save();
                    } else {
                        return response()->json([
                            'status' => 'error',
                            'message' => __('users.address_cannot_delete_primary'),
                        ]);
                    }
                }

                $address->delete();
            }

            return response()->json([
                'status' => 'success',
                'message' => __('users.address_deleted'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => __('users.error_occurred', ['error' => $e->getMessage()]),
            ]);
        }
    }

    public function addressMakePrimary(User $User, $addressId)
    {
        if ((int) $User->role_id !== 4) {
            abort(404);
        }
        $this->ensureSameCustomer($User);

        $address = UserAddress::where('user_id', $User->id)->where('id', $addressId)->first();

        if (!$address) {
            return response()->json([
                'status' => 'error',
                'message' => __('users.address_not_found'),
            ]);
        }

        try {
            if (!env('DEMO_MODE')) {
                UserAddress::where('user_id', $User->id)->update(['selected' => 0]);
                $address->selected = 1;
                $address->save();
            }

            return response()->json([
                'status' => 'success',
                'message' => __('users.address_primary_updated'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => __('users.error_occurred', ['error' => $e->getMessage()]),
            ]);
        }
    }

    public function townSelect($cityId)
    {
        return response()->json(Town::where('city_id', $cityId)->orderBy('name')->get());
    }

    public function districtSelect($townId)
    {
        return response()->json(District::where('town_id', $townId)->orderBy('name')->get());
    }

    public function neighborhoodSelect($districtId)
    {
        return response()->json(Neighborhood::where('district_id', $districtId)->orderBy('name')->get());
    }

    public function sendMessage(Request $request, User $User)
    {

        if ((int) $User->role_id !== 4) {
            return response()->json([
                'status' => 'error',
                'message' => __('users.message_cannot_send'),
            ], 404);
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
            $currentAdmin = \Illuminate\Support\Facades\Auth::guard('admin')->user();

            if (!env('DEMO_MODE')) {
                $messageModel = Message::create([
                    'from_user_id' => $currentAdmin->id,
                    'to_user_id' => $User->id,
                    'subject' => $request->subject,
                    'message' => $request->message,
                    'system_message' => $request->boolean('system_message'),
                    'is_read' => false,
                ]);
            }

            $message = __('users.message_sent');
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'status' => 'success',
                    'message' => $message,
                ]);
            }
            return redirect()->back()->with('success', $message);
        } catch (\Exception $e) {
            Log::error('Mesaj gönderim hatası: ' . $e->getMessage());
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'status' => 'error',
                    'message' => __('users.message_error', ['error' => $e->getMessage()]),
                ], 500);
            }
            return redirect()->back()->with('error', __('users.message_error', ['error' => $e->getMessage()]));
        }
    }

    /**
     * User avatar'ını IMAGE_SERVER'a yükler ve Media kaydı oluşturur
     * User'ın avatar kolonuna Media ID yazılır
     *
     * @param Request $request
     * @param int $userId User ID
     * @return int|null Media ID veya null
     */
    private function createUserAvatar(Request $request, $userId)
    {
        // Dosya kontrolü
        if (!$request->hasFile('avatar')) {
            return null;
        }

        $file = $request->file('avatar');
        if (!$file || !$file->isValid()) {
            return null;
        }

        // User bilgilerini al
        $user = User::find($userId);
        if (!$user) {
            Log::error('createUserAvatar: User bulunamadı', ['user_id' => $userId]);
            return null;
        }

        $customerId = $user->customer_id ?? $request->input('customer_id') ?? Session::get('customer_id');
        $websiteId = $user->website_id ?? $request->input('website_id') ?? Session::get('website_id');

        // user_id'yi mutlaka auth()->user()->id olarak ayarla
        $authUserId = $request->input('user_id');
        if (!$authUserId && auth()->check()) {
            $authUserId = auth()->user()->id;
        }
        if (!$authUserId) {
            if (auth()->check()) {
                $authUserId = auth()->user()->id;
            } else {
                $authUserId = 0;
            }
        }

        // user_id'yi integer'a çevir
        $authUserId = (int) $authUserId;
        $customerId = $customerId ? (int) $customerId : 0;
        $websiteId = $websiteId ? (int) $websiteId : 0;

        // IMAGE_SERVER - env'den al
        $imageServer = config('app.image_server') ?: env('IMAGE_SERVER');
        $imageServerToken = env('IMAGE_SERVER_TOKEN');

        if (!$imageServerToken) {
            Log::error('createUserAvatar: IMAGE_SERVER_TOKEN not ready');
            return null;
        }

        // URL'yi temizle (sonundaki slash'ı kaldır)
        $imageServer = rtrim($imageServer, '/');
        $uploadUrl = $imageServer . '/api/upload';

        // Debug log
        Log::info('createUserAvatar: HTTP isteği gönderiliyor', [
            'uploadUrl' => $uploadUrl,
            'customerId' => $customerId,
            'websiteId' => $websiteId,
            'userId' => $authUserId,
            'targetUserId' => $userId,
        ]);

        try {
            // Http request'i başlat
            $httpRequest = Http::withHeaders([
                'x-api-token' => $imageServerToken
            ])->asMultipart();

            // Dosyayı ekle
            $httpRequest = $httpRequest->attach('files[]', file_get_contents($file->getRealPath()), $file->getClientOriginalName());

            // POST parametrelerini ekle
            $response = $httpRequest->post($uploadUrl, [
                'customer_id' => $customerId,
                'website_id' => $websiteId,
                'user_id' => $authUserId,
                'category_id' => 0, // User avatar için category_id yok
            ]);

            // Debug log - response
            Log::info('createUserAvatar: HTTP response alındı', [
                'status' => $response->status(),
                'successful' => $response->successful(),
                'body' => $response->body()
            ]);

            if (!$response->successful()) {
                $errorMessage = 'IMAGE_SERVER upload hatası: ' . $response->status();
                $errorBody = $response->body();
                if ($errorBody) {
                    $errorMessage .= ' - ' . $errorBody;
                }
                Log::error('createUserAvatar upload hatası', [
                    'error' => $errorMessage
                ]);
                return null;
            }

            $responseData = $response->json();
            if (!$responseData) {
                Log::error('createUserAvatar: IMAGE_SERVER geçersiz response');
                return null;
            }

            if (isset($responseData['success']) && $responseData['success'] && isset($responseData['uploaded']) && !empty($responseData['uploaded'])) {
                // İlk yüklenen dosyanın bilgilerini al
                $uploadedFile = $responseData['uploaded'][0];

                // Image server'da Media kaydı zaten oluşturuldu, sadece ID'sini al
                $mediaId = $uploadedFile['id'] ?? null;

                if ($mediaId) {
                    Log::info('createUserAvatar: Image server\'dan Media ID alındı', [
                        'media_id' => $mediaId,
                        'uploaded_file' => $uploadedFile,
                    ]);
                    return $mediaId;
                } else {
                    Log::error('createUserAvatar: Image server response\'unda Media ID bulunamadı', [
                        'uploaded_file' => $uploadedFile
                    ]);
                    return null;
                }
            } else {
                $errorMessage = $responseData['error'] ?? 'Bilinmeyen hata';
                Log::error('createUserAvatar: Upload başarısız', [
                    'error' => $errorMessage
                ]);
                return null;
            }

        } catch (\Exception $e) {
            Log::error('createUserAvatar exception', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }
}
