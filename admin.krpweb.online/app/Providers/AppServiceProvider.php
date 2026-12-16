<?php

namespace App\Providers;

use App\Http\Services\FrontEndServices;
use App\Models\Category;
use App\Observers\CategoryObserver;
use App\Observers\UserObserver;
use Illuminate\Support\ServiceProvider;
use App\Models\User;
use App\Models\Product;
use App\Models\Message;
use App\Models\Type;
//use App\Models\Newsletter;

use App\Observers\ProductObserver;
use App\Observers\MessageObserver;
use App\Observers\TypeObserver;
use App\Models\Media;
use App\Observers\MediaObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(FrontEndServices::class, function($app){
            return new FrontEndServices();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        User::observe(UserObserver::class);
        Category::observe(CategoryObserver::class);
        Product::observe(ProductObserver::class);
        Message::observe(MessageObserver::class);
        Type::observe(TypeObserver::class);
        Media::observe(MediaObserver::class);
      //  Newsletter::observe(NewsletterObserver::class);
      //  Blog::observe(BlogObserver::class);
    }
}
