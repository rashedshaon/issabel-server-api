<?php
namespace App\Http\Middleware;
use Closure;
class NormalizeLegacyCallInput { public function handle($request, Closure $next){$data=[];if(!$request->has('extension')&&$request->has('extesion')){$data['extension']=$request->input('extesion');}if(!$request->has('callback_extension')&&$request->has('callback_extesion')){$data['callback_extension']=$request->input('callback_extesion');}if($data){$request->merge($data);}return $next($request);} }
