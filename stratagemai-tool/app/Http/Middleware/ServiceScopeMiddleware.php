<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ServiceScopeMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $user = Auth::user();
            $serviceId = $user->service_id;
            
            // Store the service ID in the request for easy access
            $request->attributes->set('service_id', $serviceId);
            
            // You can also store it in the session if needed
            session(['current_service_id' => $serviceId]);
        }
        
        return $next($request);
    }
}
