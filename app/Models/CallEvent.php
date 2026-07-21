<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CallEvent extends Model { public $timestamps = false; protected $fillable = ['call_request_id','event_name','action_id','uniqueid','linkedid','payload','occurred_at']; protected $casts = ['occurred_at'=>'datetime']; public function call() { return $this->belongsTo(CallRequest::class, 'call_request_id'); } }
