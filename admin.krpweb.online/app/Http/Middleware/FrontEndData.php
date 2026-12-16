<?php

namespace App\Http\Middleware;

use App\Http\Services\FrontEndServices;
use App\Models\SiteData;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Product;
use App\Models\Post;
use App\Models\Counter;
class FrontEndData
{

    protected $frontEndServices;

   
    public function __construct(FrontEndServices $frontEndServices){
            $this->frontEndServices = $frontEndServices;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        
        if(!session()->get('selectedLang')){
            session()->put('selectedLang','TR');
        }
        
        
         $ip =request()->ip();
        $response = file_get_contents("http://ip-api.com/json/{$ip}?fields=status,message,country,regionName,city,lat,lon,query");
        $data = json_decode($response, true);

        if ($data['status'] === 'success') {
            // echo "Country: " . $data['country'] . "<br>";
            // echo "City: " . $data['city'] . "<br>";
            $counter = Counter::where('ip_address','=',$ip)->where('date','=',today())->first();
            if(empty($counter)){
                $counter = new Counter();
                $counter->ip_address = $ip;
                $counter->count = 1;
                $counter->country = $data['country'];
                $counter->city = $data['regionName'] .'-'.$data['city'];
                $counter->date =today();
            }else{
                $counter->count = $counter['count']+1;
            }

            $counter->save();


        //} else {
         //   echo "Error: " . $data['message'];
        }
        
    
        
        
        // Laravel'in locale'ini selectedLang'e göre ayarla
        $selectedLang = session()->get('selectedLang');
        $locale = strtolower($selectedLang); // TR -> tr, EN -> en
        app()->setLocale($locale);
        
        $info = Post::where('type_id','=',3)
        ->where('lang','=',session()->get('selectedLang'))->first();
        $footer = Post::where('type_id','=',57)
        ->where('lang','=',session()->get('selectedLang'))->first();
     
       view()->share([  
        'langs'=> ['TR','EN'],
        'info'=>$info,
        'footer'=>$footer,
        'selectedLang' => session()->get('selectedLang', 'TR')
       ]);
       return $next($request);
    }
}
