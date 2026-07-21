<?php
namespace App\Http\Middleware;
use Closure;
class EnsureAdminCanWrite { public function handle($request,Closure $next){if($request->user()->role==='report_viewer'){abort(403,'Report Viewer accounts are read-only.');}return $next($request);} }
