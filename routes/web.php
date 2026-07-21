<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ApiClientController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\CallController;
use App\Http\Controllers\Admin\ResourcePageController;
use App\Http\Controllers\Admin\WebhookController;
use App\Http\Controllers\Admin\ExtensionController;
use App\Http\Controllers\Admin\WebhookEndpointController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\HealthController as AdminHealthController;

Route::get('/',function(){return redirect()->route('admin.login');});
Route::get('/health',HealthController::class)->name('health');
Route::prefix('admin')->name('admin.')->group(function(){
    Route::middleware('guest')->group(function(){Route::get('login',[AuthController::class,'showLogin'])->name('login');Route::post('login',[AuthController::class,'login'])->name('login.submit');Route::get('forgot-password',[AuthController::class,'forgot'])->name('password.request');Route::post('forgot-password',[AuthController::class,'sendReset'])->name('password.email');Route::get('reset-password/{token}',[AuthController::class,'resetForm'])->name('password.reset');Route::post('reset-password',[AuthController::class,'reset'])->name('password.update');});
    Route::middleware(['auth','admin.active','admin.audit'])->group(function(){
        Route::post('logout',[AuthController::class,'logout'])->name('logout');Route::get('/',DashboardController::class)->name('dashboard');
        Route::get('api-clients',[ApiClientController::class,'index'])->name('api-clients.index');Route::post('api-clients',[ApiClientController::class,'store'])->middleware('admin.write')->name('api-clients.store');Route::put('api-clients/{client}',[ApiClientController::class,'update'])->middleware('admin.write')->name('api-clients.update');Route::post('api-clients/{client}/tokens',[ApiClientController::class,'token'])->middleware('admin.write')->name('api-clients.tokens.store');Route::post('tokens/{token}/revoke',[ApiClientController::class,'revoke'])->middleware('admin.write')->name('tokens.revoke');Route::post('tokens/{token}/replace',[ApiClientController::class,'replace'])->middleware('admin.write')->name('tokens.replace');
        Route::get('extensions',[ExtensionController::class,'index'])->name('extensions.index');Route::post('extensions',[ExtensionController::class,'store'])->middleware('admin.write')->name('extensions.store');Route::put('extensions/{extension}',[ExtensionController::class,'update'])->middleware('admin.write')->name('extensions.update');
        Route::get('webhooks',[WebhookEndpointController::class,'index'])->name('webhooks.index');Route::post('webhooks',[WebhookEndpointController::class,'store'])->middleware('admin.write')->name('webhooks.store');Route::put('webhooks/{endpoint}',[WebhookEndpointController::class,'update'])->middleware('admin.write')->name('webhooks.update');
        Route::get('users',[AdminUserController::class,'index'])->name('users.index');Route::post('users',[AdminUserController::class,'store'])->middleware('admin.write')->name('users.store');Route::put('users/{user}',[AdminUserController::class,'update'])->middleware('admin.write')->name('users.update');
        Route::get('calls',[CallController::class,'index'])->name('calls.index');Route::get('calls/{call}',[CallController::class,'show'])->name('calls.show');
        Route::get('health',AdminHealthController::class)->name('health');
        Route::get('settings/{category?}',[SettingsController::class,'index'])->name('settings');Route::put('settings/{category}',[SettingsController::class,'update'])->middleware('admin.write')->name('settings.update');
        Route::post('webhook-deliveries/{delivery}/resend',[WebhookController::class,'resend'])->middleware('admin.write')->name('webhooks.resend');
        Route::get('resources/{resource}',[ResourcePageController::class,'show'])->name('resources');
    });
});
