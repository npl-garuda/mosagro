<?php
namespace App\Providers;
use App\Models\PartnerBrand;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }
    public function boot(): void
    {
        Paginator::useBootstrapFive();
        View::composer('partials.partners', function ($view) {
            $view->with(
                'partnerBrands',
                PartnerBrand::query()->activeOrdered()->get()
            );
        });
    }
}
