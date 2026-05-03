<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Carbon\Carbon;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // Get the locale from various sources in order of priority
        $locale = $this->getLocale($request);
        
        // Set the application locale
        App::setLocale($locale);
        
        // Set Carbon locale to match application locale
        Carbon::setLocale($locale);
        
        // Store in session for future requests
        Session::put('locale', $locale);
        
        return $next($request);
    }
    
    /**
     * Determine the locale to use
     */
    private function getLocale(Request $request): string
    {
        $availableLocales = ['en', 'fr'];
        $defaultLocale = config('app.locale', 'en');
        
        // 1. Check for locale parameter in request (for switching)
        if ($request->has('locale') && in_array($request->get('locale'), $availableLocales)) {
            return $request->get('locale');
        }
        
        // 2. Check session for previously set locale
        if (Session::has('locale') && in_array(Session::get('locale'), $availableLocales)) {
            return Session::get('locale');
        }
        
        // 3. Check user preference if authenticated
        if (auth()->check() && auth()->user()->locale && in_array(auth()->user()->locale, $availableLocales)) {
            return auth()->user()->locale;
        }
        
        // 4. Check browser language preference
        $browserLocale = $request->getPreferredLanguage($availableLocales);
        if ($browserLocale && in_array($browserLocale, $availableLocales)) {
            return $browserLocale;
        }
        
        // 5. Fall back to default locale
        return $defaultLocale;
    }
}
