<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Country;
use App\Models\CustomerSettings;
use App\Models\User;
use App\Models\WebSite;
use App\Models\Post;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Hash;
use App\Traits\HttpResponses;
use Illuminate\Support\Str;

class CustomerController extends Controller
{
    use HttpResponses;
    private $submit_form = true;
    /**
     * Müşteri listesi
     */
    public function index()
    {
        // Dil ayarını kontrol et
        // $locale = Session::get('admin_locale', 'tr');
        // app()->setLocale($locale);
        // \Illuminate\Support\Facades\App::setLocale($locale);
        // config(['app.locale' => $locale]);

        // $customers = Customer::orderBy('id', 'desc')->get();

        // return view('admin_panel.customers.index', [
        //     'customers' => $customers,
        //     'selectedLink' => 'sudo-customers'
        // ]);
    }

    /**
     * Yeni müşteri oluşturma formu
     */
    public function create()
    {
        // Dil ayarını kontrol et
        // $locale = Session::get('admin_locale', 'tr');
        // app()->setLocale($locale);
        // \Illuminate\Support\Facades\App::setLocale($locale);
        // config(['app.locale' => $locale]);

        // $services = Service::all();
        // $countries = Country::all();

        // return view('admin_panel.customers.create', [
        //     'selectedLink' => 'customers',
        //     'services' => $services,
        //     'countries' => $countries,
        //     'submit' => $this->submit_form,
        // ]);
    }

    /**
     * Yeni müşteri kaydetme
     */
    public function store(Request $request)
    {



        // $request->validate([
        //     'name' => 'required|string|max:255',
        //     'company_name' => 'nullable|string|max:255',
        //     'phone_number' => 'required|string|max:20',
        //     'email' => 'required|email|max:255|unique:users,email',
        //     'password' => 'required|string|min:6',
        //     'nationality' => 'nullable|integer|exists:countries,id',
        //     'services' => 'nullable|array',
        // ]);

        // Müşteri kodu oluştur

    }

    /**
     * Müşteri düzenleme formu
     */
    public function edit($id)
    {
        // Dil ayarını kontrol et

return "ok";

        $adminUser = \Illuminate\Support\Facades\Auth::guard('admin')->user();
        $isSudo = $adminUser->role_id == 1;

        // Güvenlik kontrolleri geçici olarak devre dışı - her zaman başarılı sonuç dönecek
        // TODO: Güvenlik kontrolleri tekrar aktif edilecek

        $customer = Customer::with(['websites.template', 'settings', 'users' => function($query) {
            $query->whereIn('role_id', [2, 3])->orderBy('created_at', 'desc');
        }])->findOrFail($id);

        // Güvenlik kontrolleri geçici olarak devre dışı - her zaman başarılı sonuç dönecek
        // TODO: Güvenlik kontrolleri tekrar aktif edilecek
        /*
        // Sudo olmayan admin için ekstra güvenlik kontrolü
        if (!$isSudo && $customer->id != $adminUser->customer_id) {
            return redirect()->route('dashboard');
        }
        */

        $services = Service::all();
        $countries = Country::all();

        return view('admin_panel.customers.update', [
            'customer' => $customer,
            'selectedLink' => 'customers',
            'services' => $services,
            'countries' => $countries,
            'submit' => $this->submit_form
        ]);
    }

    /**
     * Müşteri güncelleme
     */
    public function update(Request $request, $id)
    {
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        try {
            $adminUser = \Illuminate\Support\Facades\Auth::guard('admin')->user();
            $isSudo = $adminUser->role_id == 1;

            // Güvenlik kontrolleri geçici olarak devre dışı - her zaman başarılı sonuç dönecek
            // TODO: Güvenlik kontrolleri tekrar aktif edilecek
            /*
            // Sudo olmayan admin için güvenlik kontrolü
            if (!$isSudo) {
                // Eğer kendi customer_id'si değilse ana sayfaya yönlendir
                if (!$id || $id != $adminUser->customer_id) {
                    return redirect()->route('dashboard');
                }
                $message =__('profile.profile_updated');
            }else{
                $message =__('customer.customer_updated');
            }
            */
            $message = __('customer.customer_updated');

            // Validation
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'company_name' => 'nullable|string|max:255',
                'phone_number' => 'required|string|max:20',
                'email' => 'required|email|max:255',
                'nationality' => 'nullable|integer|exists:countries,id',
                'services' => 'nullable|array',
            ]);

            $customer = Customer::findOrFail($id);

            // Güvenlik kontrolleri geçici olarak devre dışı - her zaman başarılı sonuç dönecek
            // TODO: Güvenlik kontrolleri tekrar aktif edilecek
            /*
            // Sudo olmayan admin için ekstra güvenlik kontrolü
            if (!$isSudo && $customer->id != $adminUser->customer_id) {
                return redirect()->route('dashboard');
            }
            */

            // Services'i ID array'e çevir
            $servicesArray = $request->services ? array_map('intval', $request->services) : null;

            // Slug ve UUID güncellenmez - sadece diğer alanlar güncellenir
            $customer->update([
                'name' => $request->name,
                'company_name' => $request->company_name ?? null,
                'phone_number' => $request->phone_number,
                'email' => $request->email,
                'nationality' => $request->nationality ?? null,
                'services' => $servicesArray,
                'banned_until' => $request->banned_until ?? null,
                // slug ve uuid alanları update array'inde yok - bu sayede değişmez
            ]);

            // AJAX isteği için JSON response döndür
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => $message,
                ]);
            }

            // Sudo olmayan admin için customer-settings, sudo için customers.index
            return redirect()->route($isSudo ? 'customers.index' : 'customer-settings')
                ->with('success', $message);

        } catch (\Illuminate\Validation\ValidationException $e) {
            // Validation hatalarını yakala
            if ($request->ajax() || $request->wantsJson()) {
                $errors = $e->errors();
                $errorMessage = '';
                foreach ($errors as $key => $messages) {
                    $errorMessage .= implode(', ', $messages) . ' ';
                }
                return response()->json([
                    'status' => 'error',
                    'message' => trim($errorMessage) ?: __('admin.login_error'),
                ], 422);
            }
            throw $e;
        } catch (\Exception $e) {
            // Diğer hataları yakala
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $e->getMessage() ?: __('admin.login_error'),
                ], 500);
            }
            return redirect()->route($isSudo ? 'customers.index' : 'customer-settings')
                ->with('error', $e->getMessage() ?: __('admin.login_error'));
        }
    }

    /**
     * Müşteri silme
     */
    public function destroy($id)
    {
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        $customer = Customer::findOrFail($id);

        // Customer'a ait websiteleri bul
        $websites = WebSite::where('customer_id', $customer->id)->get();

        // Her website için postları ve media kayıtlarını sil
        foreach ($websites as $website) {
            // Website'e ait postları bul
            $posts = Post::where('website_id', $website->id)->get();

            foreach ($posts as $post) {
                // Post'a ait media kayıtlarını sil
                Media::where('post_id', $post->id)->delete();

                // Post'u sil
                $post->delete();
            }

            // Website'e ait diğer media kayıtlarını sil (post_id olmayanlar)
            Media::where('website_id', $website->id)
                ->where('customer_id', $customer->id)
                ->where(function($query) {
                    $query->whereNull('post_id')
                          ->orWhere('post_id', 0);
                })
                ->delete();

            // Website'i sil
            $website->delete();
        }

        // Customer'a ait diğer postları bul (website_id olmayanlar veya 0 olanlar)
        $customerPosts = Post::where('customer_id', $customer->id)
            ->where(function($query) {
                $query->whereNull('website_id')
                      ->orWhere('website_id', 0);
            })
            ->get();

        foreach ($customerPosts as $post) {
            // Post'a ait media kayıtlarını sil
            Media::where('post_id', $post->id)->delete();

            // Post'u sil
            $post->delete();
        }

        // Customer'a ait diğer media kayıtlarını sil (post_id ve website_id olmayanlar)
        Media::where('customer_id', $customer->id)
            ->where(function($query) {
                $query->where(function($q) {
                    $q->whereNull('post_id')->orWhere('post_id', 0);
                })
                ->where(function($q) {
                    $q->whereNull('website_id')->orWhere('website_id', 0);
                });
            })
            ->delete();

        // Customer'ı sil
        $customer->delete();

        return redirect()->route('customers.index')
            ->with('success', 'Müşteri ve ilişkili tüm kayıtlar silindi');
    }

    /**
     * Benzersiz müşteri kodu oluştur
     */
    private function generateCustomerCode()
    {
        $ch = true;
        while($ch){
            $code = rand(100000, 999999);
            $customer = Customer::where('customer_code', '=', $code)->first();
            $ch = (!empty($customer)) ? true : false;
        }
        return $code;
    }

    /**
     * Benzersiz admin kodu oluştur
     */
    private function generateAdminCode()
    {
        $ch = true;
        while($ch){
            $code = rand(100000, 999999);
            $user = User::where('admin_code', '=', $code)->first();
            $ch = (!empty($user)) ? true : false;
        }
        return $code;
    }

    /**
     * Customer Settings güncelleme
     */
    public function settingsUpdate(Request $request, $id)
    {
        $customer = Customer::findOrFail($id);

        $request->validate([
            'receive_messages' => 'nullable|boolean',
            'receive_comments_as_email' => 'nullable|boolean',
        ]);

        $settingsData = [
            'receive_messages' => $request->boolean('receive_messages', true),
            'receive_comments_as_email' => $request->boolean('receive_comments_as_email', false),
        ];

        // DEMO_MODE aktifse gerçek işlem yapma
        if(!env('DEMO_MODE')){
            $customer->settings()->updateOrCreate(
                ['customer_id' => $customer->id],
                $settingsData
            );
        }

        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        return response()->json([
            'status' => 'success',
            'message' => __('profile.settings_updated'),
        ]);
    }

    /**
     * Country autocomplete için API endpoint
     */
    public function countryAutocomplete(Request $request)
    {
        $query = $request->get('q', '');

        $countries = Country::where('name', 'like', '%' . $query . '%')
            ->orWhere('iso2', 'like', '%' . $query . '%')
            ->orWhere('iso3', 'like', '%' . $query . '%')
            ->limit(20)
            ->get();

        $results = $countries->map(function($country) {
            return [
                'id' => $country->id,
                'text' => $country->name . ($country->iso2 ? ' (' . $country->iso2 . ')' : ''),
                'name' => $country->name,
                'iso2' => $country->iso2,
            ];
        });

        return response()->json(['results' => $results]);
    }

    /**
     * Service autocomplete için API endpoint
     */
    public function serviceAutocomplete(Request $request)
    {
        $query = $request->get('q', '');
        $excludeIds = $request->get('exclude', []);

        $services = Service::where('name', 'like', '%' . $query . '%')
            ->orWhere('description', 'like', '%' . $query . '%')
            ->when(!empty($excludeIds), function($q) use ($excludeIds) {
                return $q->whereNotIn('id', $excludeIds);
            })
            ->limit(20)
            ->get();

        $results = $services->map(function($service) {
            return [
                'id' => $service->id,
                'text' => $service->name . ' - ' . $service->price,
                'name' => $service->name,
                'price' => $service->price,
            ];
        });

        return response()->json($results);
    }

    /**
     * Customer'a bağlı kullanıcıları listele
     */
    public function usersIndex($customerId)
    {
        $customer = Customer::with(['users' => function($query) {
            $query->whereIn('role_id', [2, 3])->orderBy('created_at', 'desc');
        }])->findOrFail($customerId);

        return response()->json([
            'success' => true,
            'users' => $customer->users
        ]);
    }

    /**
     * Customer'a bağlı kullanıcı oluştur
     */
    public function userStore(Request $request, $customerId)
    {
        $adminUser = \Illuminate\Support\Facades\Auth::guard('admin')->user();
        $isSudo = $adminUser->role_id == 1;

        // Güvenlik kontrolleri geçici olarak devre dışı - her zaman başarılı sonuç dönecek
        // TODO: Güvenlik kontrolleri tekrar aktif edilecek
        /*
        // Sudo olmayan admin için güvenlik kontrolü - sadece kendi customer_id'sine erişebilir
        if (!$isSudo && $customerId != $adminUser->customer_id) {
            return $this->error([], 'Yetkiniz yok.', 403);
        }
        */

        $customer = Customer::findOrFail($customerId);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email|max:255',
            'phone_number' => 'nullable|string|max:255',
            'password' => 'required|string|min:8',
            'role_id' => 'required|in:2,3', // 2 = admin, 3 = agent
        ]);

        $adminCode = $this->generateAdminCode();
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone_number' => $request->phone_number,
            'password' => Hash::make($request->password),
            'role_id' => $request->role_id,
            'customer_id' => $customer->id,
            'admin_code' => $adminCode,
            'email_verified_at' => now(),
        ]);

        return $this->success(['user' => $user], 'Kullanıcı başarıyla oluşturuldu.', 201);
    }

    /**
     * Customer'a bağlı kullanıcı güncelle
     */
    public function userUpdate(Request $request, $customerId, $userId)
    {
        $adminUser = \Illuminate\Support\Facades\Auth::guard('admin')->user();
        $isSudo = $adminUser->role_id == 1;

        // Güvenlik kontrolleri geçici olarak devre dışı - her zaman başarılı sonuç dönecek
        // TODO: Güvenlik kontrolleri tekrar aktif edilecek
        /*
        // Sudo olmayan admin için güvenlik kontrolü - sadece kendi customer_id'sine erişebilir
        if (!$isSudo && $customerId != $adminUser->customer_id) {
            return $this->error([], 'Yetkiniz yok.', 403);
        }
        */

        $customer = Customer::findOrFail($customerId);
        $user = User::where('customer_id', $customer->id)
            ->whereIn('role_id', [2, 3])
            ->findOrFail($userId);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id . '|max:255',
            'phone_number' => 'nullable|string|max:255',
            'password' => 'nullable|string|min:8',
            'role_id' => 'required|in:2,3', // 2 = admin, 3 = agent
        ]);

        $updateData = [
            'name' => $request->name,
            'email' => $request->email,
            'phone_number' => $request->phone_number,
           'role_id' => $request->role_id,
        ];

        if ($request->filled('password')) {
            $updateData['password'] = Hash::make($request->password);
        }

        $user->update($updateData);

        return $this->success(['user' => $user], 'Kullanıcı başarıyla güncellendi.', 200);
    }

    /**
     * Customer'a bağlı kullanıcı sil
     */
    public function userDestroy($customerId, $userId)
    {
        $adminUser = \Illuminate\Support\Facades\Auth::guard('admin')->user();
        $isSudo = $adminUser->role_id == 1;

        // Güvenlik kontrolleri geçici olarak devre dışı - her zaman başarılı sonuç dönecek
        // TODO: Güvenlik kontrolleri tekrar aktif edilecek
        /*
        // Sudo olmayan admin için güvenlik kontrolü - sadece kendi customer_id'sine erişebilir
        if (!$isSudo && $customerId != $adminUser->customer_id) {
            return $this->error([], 'Yetkiniz yok.', 403);
        }
        */

        $customer = Customer::findOrFail($customerId);
        $user = User::where('customer_id', $customer->id)
            ->whereIn('role_id', [2, 3])
            ->findOrFail($userId);

        $user->delete();

        return $this->success([], 'Kullanıcı başarıyla silindi.', 200);
    }
}
