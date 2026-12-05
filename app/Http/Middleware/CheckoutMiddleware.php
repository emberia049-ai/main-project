<?php

namespace App\Http\Middleware;

use Closure;
use Auth;
use App\Models\BusinessSetting;

class CheckoutMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $setting = BusinessSetting::where('type', 'guest_checkout_active')->first();
        $guestCheckoutActive = $setting && (string) $setting->value === '1';
        if (!$guestCheckoutActive) {
            if(Auth::check()){
                return $next($request);
            }
            else {
                session(['link' => url()->current()]);
                return redirect()->route('user.login');
            }
        }
        return $next($request);
    }
}
