<?php
namespace App\Http\Middleware;
use Closure;
class RejectUnsafeEmailCharacters { public function handle($request,Closure $next){foreach(['email'] as $field){$value=$request->input($field);if(is_string($value)&&preg_match('/[\r\n\x00]/',$value)){if($request->expectsJson()){return response()->json(['success'=>false,'message'=>'Validation failed.','errors'=>[$field=>['The email format is invalid.']]],422);}return back()->withErrors([$field=>'The email format is invalid.'])->withInput($request->except(['password','password_confirmation']));}}return $next($request);} }
