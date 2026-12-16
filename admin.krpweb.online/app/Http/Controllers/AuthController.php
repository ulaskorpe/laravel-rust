<?php

namespace App\Http\Controllers;

// use App\Http\Requests\LoginUserRequest;
// use App\Http\Requests\StoreUserRequest;
use App\Traits\HttpResponses;
use App\Traits\CapthaTrait;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\ForgetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;
class AuthController extends Controller
{
    use HttpResponses, CapthaTrait;

    public function __construct(){

    }
    public function remember_me(){
        return view('admin.call_me');
    }


    private function attachPermissions(){
        $user = User::find(Auth::guard('admin')->id()) ;
        foreach( $user->permissions as $p){

        }
    }

    public function login(Request $request){

    //  $user = User::find(8);
    //  $user->password = Hash::make('123123');
    //  $user->save();

        // Session'da dil seçimi yoksa IP'den ülke tespit et: Türkiye değilse varsayılan 'en'
        if (!Session::has('admin_locale')) {
            $ip = $request->ip();
            $isTurkey = true; // varsayılan (localhost/ hata durumunda tr)
            if ($ip && !in_array($ip, ['127.0.0.1', '::1'], true)) {
                try {
                    $response = Http::timeout(2)->get("https://ip-api.com/json/{$ip}", ['fields' => 'countryCode']);
                    if ($response->successful()) {
                        $countryCode = $response->json('countryCode');
                        $isTurkey = (strtoupper((string)$countryCode) === 'TR');
                    }
                } catch (\Throwable $e) {
                    // API hatası / timeout: varsayılan tr
                }
            }
            Session::put('admin_locale', $isTurkey ? 'tr' : 'en');
        }

        // Dil ayarını kontrol et, yoksa varsayılan olarak 'tr' kullan
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        if( Cookie::get('remember_admin_code')){

            $user = User::where('remember_token', Cookie::get('remember_admin_code'))
                ->whereNotNull('admin_code')
                ->where('admin_code', '>', 0)
                ->first();

            if ($user) {
                Auth::guard('admin')->login($user, true); // Remember me ile login
                Session::put('admin_code', $user['admin_code']);
                // Session'a customer_id ve müşteriye ait ilk website_id yaz
                if ($user->customer_id) {
                    Session::put('customer_id', $user->customer_id);
                    $firstWebsite = \App\Models\WebSite::where('customer_id', $user->customer_id)
                        ->orderBy('id', 'asc')
                        ->first();
                    if ($firstWebsite) {
                        Session::put('website_id', $firstWebsite->id);
                    } else {
                        Session::forget('website_id');
                    }
                } else {
                    Session::forget('customer_id');
                    Session::forget('website_id');
                }
            }

        }



        if(Auth::guard('admin')->check() && !empty(Auth::guard('admin')->user()->admin_code)){
             return redirect()->route('dashboard');
        }

        $captcha_image = null;
        $captcha = $this->generateImage();
        Session::put('captcha_text', $captcha['text']);
        Session::put('captcha_image', $captcha['img']);
        $captcha_image = $captcha['img'];

        return view('admin_panel.login', [
            'captcha_image' => $captcha_image,
            'locale' => $locale
        ]);
    }

    public function changeLanguage($locale){
        // Sadece 'tr' ve 'en' dillerine izin ver
        if(in_array($locale, ['tr', 'en'])){
            Session::put('admin_locale', $locale);
            app()->setLocale($locale);
            config(['app.locale' => $locale]);
        }

        // Eğer admin panel'de ise geldiği yere dön, değilse login sayfasına yönlendir
        if(Auth::guard('admin')->check()){
            return redirect()->back();
        }

        return redirect()->route('admin-login');
    }

    private function generateAdminCode(){
        $ch=true;
        while($ch){
            $token = rand(100000,999999);
            $user = User::where('admin_code','=',$token)->first();
            $ch = (!empty($user))?true:false;
        }
        return $token;
    }



    private function createToken(User $user){
        $token = $user->createToken('API Token of'.$user->name)->plainTextToken;
        Session::put('token',$token);
        return $token;
    }

    public function login_post(Request $request){
        //dd($request->all());
 //appSysLog('info', 'login_post çağrıldı', $request->all(), true);
        // Dil ayarını kontrol et
    // $user = User::find(45);
    // $user->password = Hash::make('secret2026');
    // $user->save();
    
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        config(['app.locale' => $locale]);

        // CAPTCHA doğrulaması (DEMO_MODE'da atlanır)
        if (!env('DEMO_MODE')) {
            $sessionCaptcha = (string)Session::get('captcha_text');
            $inputCaptcha = (string)$request->input('captcha');
            if(empty($sessionCaptcha) || empty($inputCaptcha) || $sessionCaptcha !== $inputCaptcha){
                $captcha = $this->generateImage();
                Session::put('captcha_text', $captcha['text']);
                Session::put('captcha_image', $captcha['img']);
                return $this->error('', __('admin.captcha_error'), 200);
            }
        }

        // Admin guard ile authentication - admin_code ile manuel kontrol
        $user = User::where('admin_code', (integer)$request->admin_code)
            ->whereNotNull('admin_code')
            ->where('admin_code', '>', 0)
            ->first();
            appSysLog('info', 'usr çağrıldı', $user , true);
        if(!$user || !Hash::check((string)$request->password, $user->password)){
            if (!env('DEMO_MODE')) {
                $captcha = $this->generateImage();
                Session::put('captcha_text', $captcha['text']);
                Session::put('captcha_image', $captcha['img']);
            }
            return $this->error('', __('admin.no_such_admin'), 200);
        }

        $this->changeLanguage(Session::get('admin_locale', $user->language ?? 'tr'));

        // Sudo rolü kontrolü
        // if(!$user->isSudo()){
           // CAPTCHA'yı yenile
            // $captcha = $this->generateImage();
            // Session::put('captcha_text', $captcha['text']);
            // Session::put('captcha_image', $captcha['img']);
            // return $this->error('', __('admin.no_sudo_permission'), 200);
        // }

        // Kullanıcı yasaklı mı kontrol et
        if($user->banned_until && Carbon::parse($user->banned_until)->isFuture()){
            return $this->error('', __('admin.account_banned'), 200);
        }

        // CAPTCHA başarılı, session'dan temizle
        if (!env('DEMO_MODE')) {
            Session::forget('captcha_text');
            Session::forget('captcha_image');
        }

        // Admin guard ile login yap
        Auth::guard('admin')->login($user);
        Session::put('admin_code', $user['admin_code']);

        // Kullanıcının customer_id ve website_id (müşteriye ait ilk website) session'a yaz
        if ($user->customer_id) {
            Session::put('customer_id', $user->customer_id);
            $firstWebsite = \App\Models\WebSite::where('customer_id', $user->customer_id)
                ->orderBy('id', 'asc')
                ->first();
            if ($firstWebsite) {
                Session::put('website_id', $firstWebsite->id);
            } else {
                Session::forget('website_id');
            }
        } else {
            Session::forget('customer_id');
            Session::forget('website_id');
        }

        // User'ın language değerini selectedLang olarak ayarla
        $userLanguage = $user->language ?? 'tr';
        // ENUM değerini uppercase'e çevir (tr -> TR, en -> EN)
        $selectedLang = strtoupper($userLanguage);
        Session::put('selectedLang', $selectedLang);

        if(!empty($request['remember_me'])) {
            $rememberToken = Str::random(60); // Generate a random token
            Cookie::queue('remember_admin_code', $rememberToken, 60*24*30);
            $user->remember_token = $rememberToken;
            $user->save();
           // appSysLog($rememberToken,'remember_me',$user->toArray(),true);
        }

        return  $this->success(['user'=>$user,'token'=>$this->createToken($user)], __('admin.login_success'), 200);
    }

    public function captchaImage($image){
        $imagePath = public_path('files/captha/' . $image);

        if(file_exists($imagePath)){
            return response()->file($imagePath, ['Content-Type' => 'image/png']);
        }

        abort(404);
    }

    /**
     * Şifremi unuttum formu POST: name, email, telefon ve captcha ile forget_passwords tablosuna yazar.
     */
    public function forgetPasswordPost(Request $request)
    {
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        config(['app.locale' => $locale]);

        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email',
            'phone_number' => 'required|string|max:50',
        ];
        if (!env('DEMO_MODE')) {
            $rules['captcha'] = 'required|string';
        }
        $validated = $request->validate($rules);

        if (!env('DEMO_MODE')) {
            $sessionCaptcha = (string) Session::get('captcha_text');
            $inputCaptcha = (string) $request->input('captcha');
            if (empty($sessionCaptcha) || empty($inputCaptcha) || $sessionCaptcha !== $inputCaptcha) {
                $captcha = $this->generateImage();
                Session::put('captcha_text', $captcha['text']);
                Session::put('captcha_image', $captcha['img']);
                return $this->error('', __('admin.captcha_error'), 200);
            }
        }

        if (!env('DEMO_MODE')) {
            ForgetPassword::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone_number' => $validated['phone_number'],
                'expires_at' => now()->addHours(24),
            ]);
        }

        // Yeni captcha üret ki tek kullanımlık kalsın (DEMO_MODE'da da gösterim için)
        $captcha = $this->generateImage();
        Session::put('captcha_text', $captcha['text']);
        Session::put('captcha_image', $captcha['img']);

        return $this->success([
            'image_url' => route('captcha-image', $captcha['img']),
        ], __('admin.fp_success'), 200);
    }

    public function refreshCaptcha(){
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        config(['app.locale' => $locale]);

        // Yeni CAPTCHA oluştur
        $captcha = $this->generateImage();
        Session::put('captcha_text', $captcha['text']);
        Session::put('captcha_image', $captcha['img']);

        return response()->json([
            'success' => true,
            'image_url' => route('captcha-image', $captcha['img'])
        ]);
    }

    public function logout(Request $request){
        Cookie::queue('remember_admin_code', '',0);
       //  Auth::guard('admin')->user()->currentAccessToken()->delete();
        Auth::guard('admin')->logout();

        Session::forget('admin_code');
        Session::forget('customer_id');
        Session::forget('website_id');
       //  return $this->success('','logged out',200);
       return redirect(route('admin-login'));
    }
}
