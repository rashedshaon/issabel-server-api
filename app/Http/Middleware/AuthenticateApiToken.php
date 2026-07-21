<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class AuthenticateApiToken
{
    public function handle($request, Closure $next)
    {
        $raw=$request->bearerToken();$token=$raw?ApiToken::with('client')->where('token_hash',hash('sha256',$raw))->first():null;
        if(!$token||!hash_equals($token->token_hash,hash('sha256',(string)$raw))||$token->revoked_at||($token->expires_at&&$token->expires_at->isPast())||!$token->client||!$token->client->is_active||($token->client->expires_at&&$token->client->expires_at->isPast())){return $this->unauthorized();}
        if(!$this->ipAllowed($request->ip(),$token->client->allowedIpList())){return response()->json(['success'=>false,'message'=>'This IP address is not allowed.','request_id'=>(string)Str::uuid()],403);}
        $minute=now()->format('YmdHi');$key='api-rate:'.$token->api_client_id.':'.$minute;$count=Cache::increment($key);if($count===1){Cache::put($key,1,70);}if($count>$token->client->rate_limit_per_minute){return response()->json(['success'=>false,'message'=>'Rate limit exceeded.','request_id'=>(string)Str::uuid()],429);}
        $token->forceFill(['last_used_at'=>now(),'last_used_ip'=>$request->ip()])->save();$token->client->forceFill(['last_used_at'=>now(),'last_used_ip'=>$request->ip()])->save();
        $request->attributes->set('api_token',$token);$request->attributes->set('api_client',$token->client);return $next($request);
    }
    private function unauthorized(){return response()->json(['success'=>false,'message'=>'Invalid or missing access token.','request_id'=>(string)Str::uuid()],401);}
    private function ipAllowed($ip,array $rules){if(!$rules){return true;}foreach($rules as $rule){if($ip===$rule){return true;}if(strpos($rule,'/')!==false&&$this->cidrContains($rule,$ip)){return true;}}return false;}
    private function cidrContains($cidr,$ip){list($network,$prefix)=array_pad(explode('/',$cidr,2),2,null);$networkBin=@inet_pton($network);$ipBin=@inet_pton($ip);if($networkBin===false||$ipBin===false||strlen($networkBin)!==strlen($ipBin)){return false;}$prefix=(int)$prefix;$max=strlen($networkBin)*8;if($prefix<0||$prefix>$max){return false;}$bytes=intdiv($prefix,8);$bits=$prefix%8;if(substr($networkBin,0,$bytes)!==substr($ipBin,0,$bytes)){return false;}if($bits===0){return true;}$mask=(0xff<<(8-$bits))&0xff;return (ord($networkBin[$bytes])&$mask)===(ord($ipBin[$bytes])&$mask);}
}
