<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Traits\HttpResponses;

use App\Models\User;
use App\Models\Permission;
// use Illuminate\Support\Facades\Hash;
// use Illuminate\Support\Str;
// use Illuminate\Support\Facades\Session;
  use Illuminate\Support\Facades\Auth;
// use Illuminate\Support\Facades\Log;
use App\Models\Counter;
use App\Models\Type as Type;
use Illuminate\Support\Facades\Session;
class DashboardController extends Controller
{

    public function __construct()
    {
         $this->middleware('checkAdmin');

    }

    public function index( Request $request, $type= 'menu_item' ){

        $adminUser = Auth::guard('admin')->user();
        $customerId = $adminUser->customer_id;

        if(empty($customerId)){
            Auth::guard('admin')->logout();
            Session::forget('admin_code');
            Session::forget('customer_id');
            Session::forget('website_id');
            return redirect()->route('admin-login');
        }

        $websiteId = null;
        if ($adminUser->customer) {
            $firstWebsite = $adminUser->customer->websites()->first();
            if ($firstWebsite) {
                $websiteId = $firstWebsite->id;
            }
        }

        $type = Type::where('slug','=',$type)->first();
        if(empty($type)){
            $type = Type::where('slug','=','top_banner')->first();
        }

        $defaultEnd = now()->toDateString();
        $defaultStart = now()->subMonth()->toDateString();
        $selectedCountry = $request->country ?? '';
        $selectedStart = $request->start ?: $defaultStart;
        $selectedEnd = $request->end ?: $defaultEnd;

        // Filtre formu için ülke listesi (grafik verisi sadece getGraphs'tan AJAX ile gelir)
        $countries = Counter::select('country')
            ->distinct()
            ->whereNotNull('country')
            ->where('country', '!=', '');

        if(!env('DEMO_MODE')){
            $countries->where('customer_id', $customerId);
        }
        if($websiteId && !env('DEMO_MODE')){
            $countries->where('website_id', $websiteId);
        }
        $countries = $countries->orderBy('country')->pluck('country');

        return view('admin_panel.index',[
            'type' => $type,
            'selectedLink' => 'dashboard',
            'countries' => $countries,
            'selectedCountry' => $selectedCountry,
            'selectedStart' => $selectedStart,
            'selectedEnd' => $selectedEnd
        ]);
    }

    /**
     * AJAX: Grafik verisini döndürür (dashboard_graphs partial). Filtre parametreleri request'ten alınır.
     */
    public function getGraphs(Request $request)
    {
        $adminUser = Auth::guard('admin')->user();
        $customerId =  $adminUser->customer_id;
        if (empty($customerId)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $websiteId =  session()->get('website_id') ?: null;
        if ($adminUser->customer && empty($websiteId)) {
            $firstWebsite = $adminUser->customer->websites()->first();
            if ($firstWebsite) {
                $websiteId = $firstWebsite->id;
            }
        }

        $defaultEnd = now()->toDateString();
        $defaultStart = now()->subMonth()->toDateString();
        $start = $request->start ?: $defaultStart;
            $end = $request->end ?: $defaultEnd;
        $dailyData = Counter::selectRaw('date, COUNT(DISTINCT ip_address) as unique_ips, SUM(count) as total_visits')
      ;
        if (!env('DEMO_MODE')) {
       
         $dailyData->where('customer_id', $customerId);
         $countryData = Counter::selectRaw('country, SUM(count) as total_visits') ->where('customer_id', $customerId);
            if ($request->has('country') && $request->country) {
                $dailyData->where('country', $request->country);
            }
            if ($websiteId) {
                $countryData->where('website_id','=', $websiteId);
               $dailyData->where('website_id','=', $websiteId);
            }

            if ($request->has('country') && $request->country) {
                $countryData->where('country', $request->country);
                $dailyData->where('country', $request->country);
            }

            $dailyData->where('date', '>=', $start)->where('date', '<=', $end);
           
            $dailyData = $dailyData->groupBy('date')->orderBy('date')->get();

         
            $countryData->where('date', '>=', $start)->where('date', '<=', $end);
            $countryData = $countryData->groupBy('country')->orderByDesc('total_visits')->get();
        } else {
      
        
          $countryData = Counter::selectRaw('country, SUM(count) as total_visits');
          $countryData = $countryData->groupBy('country')->orderByDesc('total_visits')->get();
          $dailyData->where('date', '>=', '2026-02-01')->where('date', '<=', '2026-03-01');
          $dailyData = $dailyData->groupBy('date')->orderBy('date')->get();
 
        }

        return view('admin_panel.dashboard_graphs', [
            'dailyData' => $dailyData,
            'countryData' => $countryData,
        ]);
    }
}
