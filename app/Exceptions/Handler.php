<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    public function render($request, Throwable $exception)
    {
        if ($request->is('api/*') && $exception instanceof ValidationException) {
            return response()->json(['success'=>false,'message'=>'Validation failed.','errors'=>$exception->errors(),'request_id'=>$request->attributes->get('request_id',(string)Str::uuid())],422);
        }
        if ($request->is('api/*') && !config('app.debug')) {
            $response=parent::render($request,$exception);$status=$response->getStatusCode();
            if($status>=500){return response()->json(['success'=>false,'message'=>'An internal error occurred.','request_id'=>$request->attributes->get('request_id',(string)Str::uuid())],$status);}
        }
        return parent::render($request,$exception);
    }
}
