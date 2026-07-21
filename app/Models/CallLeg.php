<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CallLeg extends Model { protected $fillable = ['call_request_id','type','channel','uniqueid','linkedid','status','answered_at','ended_at']; protected $casts = ['answered_at'=>'datetime','ended_at'=>'datetime']; public function call() { return $this->belongsTo(CallRequest::class, 'call_request_id'); } }
