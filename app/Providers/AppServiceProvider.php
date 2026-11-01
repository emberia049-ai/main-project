<?php

namespace App\Providers;

use App\Contracts\RefundProvider;
use App\Services\SafepayRefundProvider;
use GuzzleHttp\Client;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
  /**
   * Bootstrap any application services.
   *
   * @return void
   */
  public function boot()
  {
      Schema::defaultStringLength(191);
      Paginator::useBootstrap();
  }

  /**
   * Register any application services.
   *
   * @return void
   */
  public function register()
  {
    // Resolution remains fail-closed because the adapter validates enabled/host/onboarding flags on every call.
    $this->app->bind(RefundProvider::class, fn () => new SafepayRefundProvider(
      new Client(), (array) config('refunds.safepay', [])
    ));
  }
}
