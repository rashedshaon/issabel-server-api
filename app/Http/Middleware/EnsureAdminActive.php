<?php
namespace App\Http\Middleware;
use Closure;
class EnsureAdminActive { public function handle($request,Closure $next){if(!$request->user()||!$request->user()->is_active){auth()->logout();return redirect()->route('admin.login')->withErrors(['email'=>'This administrator account is inactive.']);}return $next($request);} }
