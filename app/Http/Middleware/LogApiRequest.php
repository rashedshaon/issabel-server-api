<?php
namespace App\Http\Middleware;
use App\Models\ApiRequestLog;
use Closure;
use Illuminate\Support\Str;
class LogApiRequest { public function handle($request,Closure $next){$start=microtime(true);$uuid=(string)Str::uuid();$request->attributes->set('request_id',$uuid);$response=$next($request);$client=$request->attributes->get('api_client');ApiRequestLog::create(['request_uuid'=>$uuid,'api_client_id'=>$client?$client->id:null,'method'=>$request->method(),'path'=>'/'.ltrim($request->path(),'/'),'ip_address'=>$request->ip(),'response_status'=>$response->getStatusCode(),'duration_ms'=>(int)round((microtime(true)-$start)*1000),'created_at'=>now()]);return $response;} }
