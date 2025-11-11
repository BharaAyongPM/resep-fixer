<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SimpleAuth
{
    public function handle(Request $request, Closure $next)
    {
        if (!$request->session()->get('auth_ok')) {
            // simpan intended URL supaya habis login bisa balik
            $request->session()->put('url.intended', $request->fullUrl());
            return redirect()->route('login.form');
        }
        return $next($request);
    }
}
