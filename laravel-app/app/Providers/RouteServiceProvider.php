<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * This namespace is applied to your controller routes.
     *
     * In addition, it is set as the URL generator's root namespace.
     *
     * @var string
     */
    protected $namespace = 'App\Http\Controllers';

    /**
     * Define your route model bindings, pattern filters, etc.
     *
     * @return void
     */
    public function boot()
    {
        //

        parent::boot();
    }

    /**
     * Define the routes for the application.
     *
     * @return void
     */
    public function map()
    {
        $this->mapApiRoutes();

        $this->mapWebRoutes();

        $this->mapSecurityRoutes();

        $this->mapCothRoutes();

        $this->mapProductPriceRoutes();

        $this->mapPayoutCodeRoutes();

        $this->mapIncomeStockRoutes();

        $this->mapVisaPayRoutes();

        $this->mapPaymentRequestRoutes();

        $this->mapPublicDepositVisaRoutes();

        $this->mapInvoiceApplePayRoutes();

        //
    }

    /**
     * Define the "web" routes for the application.
     *
     * These routes all receive session state, CSRF protection, etc.
     *
     * @return void
     */
    protected function mapWebRoutes()
    {
        Route::middleware('web')
             ->namespace($this->namespace)
             ->group(base_path('routes/web.php'));
    }

    /**
     * Define the "api" routes for the application.
     *
     * These routes are typically stateless.
     *
     * @return void
     */
    protected function mapApiRoutes()
    {
        Route::prefix('api')
             ->middleware('api')
             ->namespace($this->namespace)
             ->group(base_path('routes/api.php'));
    }

    protected function mapSecurityRoutes()
    {
        Route::namespace($this->namespace)
             ->group(base_path('routes/security.php'));
    }

    protected function mapCothRoutes()
    {
        Route::namespace($this->namespace)
             ->group(base_path('routes/coth.php'));
    }

    protected function mapProductPriceRoutes()
    {
        Route::namespace($this->namespace)
             ->group(base_path('routes/product_prices.php'));
    }

    protected function mapPayoutCodeRoutes()
    {
        Route::namespace($this->namespace)
             ->group(base_path('routes/payout_code.php'));
    }

    protected function mapIncomeStockRoutes()
    {
        Route::namespace($this->namespace)
             ->group(base_path('routes/income_stock.php'));
    }

    protected function mapVisaPayRoutes()
    {
        Route::namespace($this->namespace)
             ->group(base_path('routes/visa_pay.php'));
    }

    protected function mapPaymentRequestRoutes()
    {
        Route::namespace($this->namespace)
             ->group(base_path('routes/payment_request.php'));
    }

    protected function mapPublicDepositVisaRoutes()
    {
        Route::namespace($this->namespace)
             ->group(base_path('routes/public_deposit_visa.php'));
    }

    protected function mapInvoiceApplePayRoutes()
    {
        Route::namespace($this->namespace)
             ->group(base_path('routes/invoice_apple_pay.php'));
    }
}
