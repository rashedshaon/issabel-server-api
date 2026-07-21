<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class WebhookDelivery extends Model { protected $fillable = ['event_uuid','call_request_id','webhook_endpoint_id','event_name','url','payload','status','attempt_count','http_status','response_body','last_error','next_attempt_at','delivered_at']; protected $casts = ['next_attempt_at'=>'datetime','delivered_at'=>'datetime']; public function call(){return $this->belongsTo(CallRequest::class,'call_request_id');} public function endpoint(){return $this->belongsTo(WebhookEndpoint::class,'webhook_endpoint_id');} }
