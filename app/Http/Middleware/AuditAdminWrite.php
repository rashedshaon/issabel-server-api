<?php
namespace App\Http\Middleware;
use App\Models\AuditLog;use Closure;
class AuditAdminWrite { public function handle($request,Closure $next){$response=$next($request);if(!$request->isMethodSafe()&&$request->user()){AuditLog::create(['user_id'=>$request->user()->id,'action'=>'admin.route.'.($request->route()&&$request->route()->getName()?$request->route()->getName():'unnamed'),'ip_address'=>$request->ip(),'metadata'=>json_encode(['method'=>$request->method(),'path'=>'/'.ltrim($request->path(),'/')]),'created_at'=>now()]);}return $response;} }
