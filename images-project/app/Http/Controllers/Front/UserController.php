<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\GeneralHelper;
use App\Http\Services\FrontEndServices;
use App\Mail\ForgetPasswordMail;
use Illuminate\Http\Request;
//use App\Models\Product;
use Illuminate\Support\Facades\Session;
use App\Models\User;
use App\Traits\HttpResponses;
use Exception;
//use Faker\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
//use App\Models\Permission;
 
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cookie;
class UserController extends Controller
{



    private $service ;
    public function __construct(FrontEndServices $service){
        $this->service =  $service;
    }

    use HttpResponses;

    private function checkCookie(){
        if( Cookie::get('remember_me')){
             
            $user = User::where('remember_token', Cookie::get('remember_me'))->first();
       
            if ($user) {
            Auth::login($user);

                Session::put('user_code',$user['user_code']);
                return redirect('/');
            }
              
        }
    }

    



    public function user_profile($select=1){
        // $faker = Factory::create();
        // return $faker->userName();
        // $users = User::all();
        // foreach($users as $user){
        //     $user->username=  GeneralHelper::fixName($user['name']) ;
        //     $user->save();
        // }
        // die();
            $select = (!in_array($select,[1,2,3,4,5]))?1:$select;
     
        $user = User::where('user_code','=',Session::get('user_code'))->first();
        
        if($user) {
            $user->loadMissing('settings');
        }

        return view('front.profile',[
            'title'=>'Hesabım',
            'user'=>$user,
            'userSettings'=>$user->settings ?? new \App\Models\UserSetting(),
            'selected'=>$select
        ]);
    }
    public function user_profile_post(Request $request){
        if(!empty(Session::get('user_code'))){
        try{
            $msg ="Bilgileriniz Güncellendi";

            $avatar = $this->service->create_avatar($request);

           $user = User::where('user_code','=',Session::get('user_code'))->first();
           if(!empty($user['id'])){
           $user->name = $request['name'];
           $user->username = $request['username'];
            $user->avatar = $avatar ;
            $user->about = $request['about'] ;
           $user->phone_number = (!empty($request->phone_number))?$request->phone_number:'';
        
            if($request['email']!=$user['email']){
                 $user->new_email = $request['email'];
                 $msg.= " Eposta bilginizin de güncellenmesi için epostanıza gönderilen linki kullanınız";
            }
            
            // Language güncelleme
            if($request->has('language') && in_array($request->language, ['tr', 'en'])){
                $user->language = $request->language;
                // Session'ı da güncelle
                Session::put('selectedLang', strtoupper($request->language));
            }
 
            $user->save();
            

 
             return  $this->success([''],$msg ,200);
            }else{
                return  $this->success([''],"WTF!!" ,200);
            }
         }catch (Exception $e){
            // return response()->json(['error' => $e->getMessage()], 500);
             return  $this->error([''], $e->getMessage() ,500);
         } 
        }
    }

    public function forget_password(){
        if(!empty(Session::get('user_code'))){
            return redirect(route('index'));
        }else{
           $data  =  $this->service->generateImage();
        return view('front.login_register',['action'=>'forget_pw',
            'todo'=>'Şifremi Unuttum'
        ,'products'=>$this->service->pick_items(),'img'=>$data['img'],'text'=>$data['text']]);
        }
    }

    public function email_update($token){
        $msg = "Böyle bir kullanıcı bulunamadı";
        $user = User::where('remember_token','=',$token)->first();
        
        if(!empty($user) && (!empty($user['new_email']))){
             
                $msg = "EPosta adresiniz".$user['new_email']. " olarak güncellenmiştir";
                $user->email = $user['new_email'];
                $user->new_email = null;
                $user->save();
           
            return view('front.confirm',['msg'=>$msg]);
        }else{
            return redirect(route('index'));
        }
        
    }

    public function check_old_password($password){
        if(!empty(Session::get('user_code'))){
            $user = User::where('user_code','=',Session::get('user_code'))->first();
            if(!empty($user)){
                if(Hash::check($password, $user->password)){
                    return response()->json('ok');
                }else{
                    return response()->json('Mevcut şifreniz hatalı');
                }
            }
        }
        return response()->json('Kullanıcı bulunamadı');
    }

    public function password_update(Request $request){
        if(!empty(Session::get('user_code'))){
            try{
                $user = User::where('user_code','=',Session::get('user_code'))->first();
                
                if(empty($user)){
                    return $this->error([''], 'Kullanıcı bulunamadı', 404);
                }

                // Validasyon
                try {
                    $request->validate([
                        'old_password' => 'required|string',
                        'password' => 'required|string|min:6|confirmed',
                    ], [
                        'old_password.required' => 'Mevcut şifrenizi giriniz.',
                        'password.required' => 'Yeni şifrenizi giriniz.',
                        'password.min' => 'Şifreniz en az 6 karakter olmalıdır.',
                        'password.confirmed' => 'Yeni şifreler eşleşmiyor.',
                    ]);
                } catch (\Illuminate\Validation\ValidationException $e) {
                    return $this->error([''], $e->validator->errors()->first(), 422);
                }

                // Eski şifre kontrolü
                if(!Hash::check($request->old_password, $user->password)){
                    return $this->error([''], 'Mevcut şifreniz hatalı', 400);
                }

                // Yeni şifreyi güncelle
                $user->password = Hash::make($request->password);
                $user->save();

                return $this->success([''], 'Şifreniz başarıyla güncellendi', 200);
                
            }catch (Exception $e){
                return $this->error([''], $e->getMessage(), 500);
            }
        }
        return $this->error([''], 'Oturum bulunamadı', 401);
    }

    public function settings_update(Request $request){
        if(!empty(Session::get('user_code'))){
            try{
                $user = User::where('user_code','=',Session::get('user_code'))->first();
                
                if(empty($user)){
                    return $this->error([''], 'Kullanıcı bulunamadı', 404);
                }

                // Validasyon
                try {
                    $request->validate([
                        'settings.receive_messages' => ['nullable', 'boolean'],
                        'settings.friendship_allow' => ['nullable', 'boolean'],
                        'settings.receive_emails' => ['nullable', 'boolean'],
                        'settings.bid_inform' => ['nullable', 'boolean'],
                    ]);
                } catch (\Illuminate\Validation\ValidationException $e) {
                    return $this->error([''], $e->validator->errors()->first(), 422);
                }

                // Settings'i güncelle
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

                return $this->success([''], 'Ayarlarınız başarıyla güncellendi', 200);
                
            }catch (Exception $e){
                return $this->error([''], $e->getMessage(), 500);
            }
        }
        return $this->error([''], 'Oturum bulunamadı', 401);
    }



    public function login(){
        $this->checkCookie();
        if(!empty(Session::get('user_code'))){
            return redirect(route('index'));
        }else{
           $data  =  $this->service->generateImage();
          
        return view('front.login_register',['action'=>'user_login',
        'todo'=>'Üye Giriş','products'=>$this->service->pick_items(),'img'=>$data['img'],'text'=>$data['text']]);
        }
    }

    public function register(){
        $this->checkCookie();
        if(!empty(Session::get('user_code'))){
        
            return redirect(route('index'));
        }else{
            $data  =  $this->service->generateImage();
            return view('front.login_register',['action'=>'user_register'
            
            ,'todo'=>'Üye Kayıt'
            ,'products'=>$this->service->pick_items(),'img'=>$data['img'],'text'=>$data['text']]);
        }
       
    }

    public function register_user(Request $request){
 
        try{
           
        
           
           $user = User::create([
                'name'=>$request->name,
                'username'=>(!empty($request->username))?$request->username:GeneralHelper::fixName($request->name),
                'phone_number'=>(!empty($request->phone_number))?$request->phone_number:'',
                'email'=>$request->email,
                'password'=> Hash::make($request->password),
                'remember_token' => Str::random(20).rand(1000,5000),
                'user_code'=>$this->service->generateUserCode()
        ]);

            return  $this->success([''],"Kaydınız tamamlandı lütfen eposta kutunuzu kontrol ediniz" ,201);
        }catch (Exception $e){
           // return response()->json(['error' => $e->getMessage()], 500);
            return  $this->error([''], $e->getMessage() ,500);
        } 
    }

    public function login_user(Request $request){

         
        $user = User::where('email', $request['username_or_email'])->where('user_code','>',0)->first();
           if(empty($user)){
            $user = User::where('username', $request['username_or_email'])->where('user_code','>',0)->first();
            if(empty($user)){
                $user = User::where('user_code', $request['username_or_email'])->where('user_code','>',0)->first();
               }
           }
       // $user = User::where('admin_code',$request->admin_code)->first();

       if ($user && Hash::check($request['password'], $user->password)) {
        // Kullanıcının yasaklı olup olmadığını kontrol et
        if ($user->banned_until && \Carbon\Carbon::parse($user->banned_until)->isFuture()) {
            $bannedUntil = \Carbon\Carbon::parse($user->banned_until)->format('d.m.Y H:i');
            return response()->json([
                'message' => "Hesabınız {$bannedUntil} tarihine kadar yasaklanmıştır.",
                'status' => 'error'
            ], 403);
        }
        
        Auth::attempt(['user_code' =>(integer)$user['user_code'], 'password' =>(string)$request->password]);
        Session::put('user_code',$user['user_code']);
        
        // User'ın language değerini selectedLang olarak ayarla
        $userLanguage = $user->language ?? 'tr';
        // ENUM değerini uppercase'e çevir (tr -> TR, en -> EN)
        $selectedLang = strtoupper($userLanguage);
        Session::put('selectedLang', $selectedLang);
        
        if(!empty($request['remember_me'])) {
                $rememberToken = Str::random(60); // Generate a random token
                 
                //  return Cookie::get('remember_me');

                $user->remember_token = $rememberToken;
                $user->save();

                Cookie::queue('remember_me', $rememberToken, 60*24*30);
               // $remember=$request['remember_me'];
            }

        return  $this->success(['user'=>Auth::user()],"Giriş Başarılı" ,200);

        
    } else {
        // Authentication failed
        return response()->json(['message' => 'Invalid credentials'], 401);
    }

          
       

    }


    public function forget_pw_post(Request $request){
        // if(!Auth::attempt(['username' =>(string)$request->username_or_email, 'password' =>(string)$request->password])){
        //     if(!Auth::attempt(['email' =>(string)$request->username_or_email, 'password' =>(string)$request->password])){
        //         if(!Auth::attempt(['user_code' =>(integer)$request->username_or_email, 'password' =>(string)$request->password])){
        //             return $this->error('','böyle bir kullanıcı yok',200);
        //         }
        //     }
        // }
       
           // $user = User::where('email','=',$request['username_or_email'])
 
           $user = User::where('email', $request['username_or_email'])->first();
           if(empty($user)){
            $user = User::where('username', $request['username_or_email'])->first();
            if(empty($user)){
                $user = User::where('user_code', $request['username_or_email'])->first();
               }
           }
 

           if(!empty($user)){
            
            $pw = GeneralHelper::randomPassword(8,1);

            
            $user->password = Hash::make($pw);
            $user->save();


            Mail::to($user['email'])->send(new ForgetPasswordMail($user['name'],$pw));
            return  $this->success('',"Yeni Şifre ".$user['email']." adresinize gönderildi" ,200);
           }else{
            return $this->error('','böyle bir kullanıcı yok',200);
           }
        

    }
    public function confirm_user($token){
        $msg = "Böyle bir kullanıcı bulunamadı";
        $user = User::where('remember_token','=',$token)->first();
        if(!empty($user)){
            if(empty($user['email_verified_at'])){
                $msg = "Katılımınız için teşekkür ederiz, üyeliğiniz tamamlandı";
                $user->email_verified_at = now();
             
                $user->save();
               Auth::login($user);
                Session::put('user_code',$user['user_code']);
            }else{
                $msg = "Üyeliğiniz daha önce aktive edilmiş, lütfen giriş yapınız.";
            }
        }
        return view('front.confirm',['msg'=>$msg]);
    }


    public function check_phone($phone){
        
        $user = User::where('admin_code','=',Session::get('admin_code'))->first();
        $ch = User::where('phone_number','=',$phone)->where('id','<>',$user['id'])
        ->whereIn('role_id',[4,5])
        ->first();
        if($ch){
            return response()->json('bu telefon ile başka bir kullanıcı kayıtlı');
        }
 
    return response()->json("ok");
}


public function check_email($email){
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $user = User::where('admin_code','=',Session::get('admin_code'))->first();
        $ch = User::where('email','=',$email)
        ->whereIn('role_id',[4,5])
        ->where('id','<>',$user['id'])->first();
        if($ch){
            return response()->json('bu email adresi ile başka bir admin kayıtlı');
        }
    } else {
       return response()->json("geçersiz email adresi");
    }
    return response()->json("ok");
}

    public function email_check($email){
            $err = "ok";
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $err = "Geçersiz eposta adresi";
            }else{

                if(!empty(Session::get('user_code'))){
                    $user = User::select('id')->where('user_code','=',Session::get('user_code'))->first();
                    $id = $user['id'];
                }else{
                    $id = 0;
                }
                    

                $user = User::where('email','=',$email)->where('id','<>',$id)->first();
                $err = (!empty($user))?"Bu eposta ile başka bir kullanıcı kayıtlı":"ok";
            }
    
    
            return response()->json($err);
    
        }

        public function cancel_email_update(){
            if(!empty(Session::get('user_code'))){
                $user = User::where('user_code','=',Session::get('user_code'))->first();
           
                $user->new_email = null;
                $user->save();

                return response()->json("ok");
            }

        }
        public function logout(Request $request){
            Cookie::queue('remember_me', '',0);
            Auth::logout();
            Session::forget('user_code');
            return redirect('/');
        }
        public function username_check($username){
            $err = "ok";
            if (strlen($username)<6) {
            $err = "kullanıcı adınız 6 karakterden az olmamalıdır";
            }else{
                if(!empty(Session::get('user_code'))){
                    $user = User::select('id')->where('user_code','=',Session::get('user_code'))->first();
                    $id = $user['id'];
                }else{
                    $id = 0;
                }
            
                $user = User::where('username','=',$username)->where('id','<>',$id)->first();
                $err = (!empty($user))?"Bu kullanıcı adı ile başka bir kullanıcı kayıtlı":"ok";
            }
    
    
            return response()->json($err);
    
        }

        public function phone_check($phone_number){
         
            $err = "ok";
            if (!is_int(intval($phone_number)) || ($phone_number < 5000000000 || $phone_number>5999999999)) {
            $err = "Lütfen geçerli bir telefon numarası giriniz ";
            
        }else{
            if(!empty(Session::get('user_code'))){
                $user = User::select('id')->where('user_code','=',Session::get('user_code'))->whereIn('role_id',[4,5])->first();
                $id = $user['id'];
            }else{
                $id = 0;
            }
        
            $user = User::where('phone_number','=',$phone_number)->where('id','<>',$id)->first();
            $err = (!empty($user))?"Bu telefon numarası ile başka bir kullanıcı kayıtlı":"ok";
        }
 
                return response()->json($err);
    
        }


   
         
    
      
}
