<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CallController;

Route::prefix('v1')->middleware(['api.log','api.token','legacy.input'])->group(function(){
    Route::post('calls/click-to-call',[CallController::class,'clickToCall']);
    Route::post('calls/rvc',[CallController::class,'rvc']);
    Route::post('calls/dtmf-callback',[CallController::class,'dtmf']);
    Route::get('calls/external/{type}/{id}',[CallController::class,'external'])->where('id','[^/]+');
    Route::get('calls/{uuid}',[CallController::class,'show'])->whereUuid('uuid');
});
