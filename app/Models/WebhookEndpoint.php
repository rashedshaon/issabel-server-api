<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
class WebhookEndpoint extends Model { protected $fillable = ['api_client_id','url','secret','events','timeout_seconds','max_attempts','retry_delay_seconds','is_enabled']; protected $casts = ['is_enabled'=>'boolean']; protected $hidden = ['secret']; public function client(){return $this->belongsTo(ApiClient::class,'api_client_id');} public function setSecretAttribute($value){if($value){$this->attributes['secret']=Crypt::encryptString($value);}} public function getPlainSecretAttribute(){return $this->secret ? Crypt::decryptString($this->secret) : null;} }
