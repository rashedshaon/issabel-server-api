<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CallRequest extends Model
{
    const TYPE_CLICK = 'click_to_call';
    const TYPE_RVC = 'rvc';
    const TYPE_DTMF = 'dtmf_callback';
    const FINAL_STATUSES = ['completed', 'no_answer', 'no_input', 'invalid_input', 'cancelled', 'failed'];

    protected $fillable = ['uuid','api_client_id','external_id','type','extension','phone_number','caller_id','audio_asset_id','success_audio_asset_id','fallback_audio_asset_id','expected_user_input','received_user_input','callback_extension','callback_status','max_retry','retry_count','ami_action_id','asterisk_uniqueid','asterisk_linkedid','status','failure_reason','hangup_cause','requested_at','started_at','answered_at','ended_at','duration_seconds','request_payload','result_payload'];
    protected $casts = ['requested_at'=>'datetime','started_at'=>'datetime','answered_at'=>'datetime','ended_at'=>'datetime'];
    public function client() { return $this->belongsTo(ApiClient::class, 'api_client_id'); }
    public function events() { return $this->hasMany(CallEvent::class); }
    public function legs() { return $this->hasMany(CallLeg::class); }
    public function audioAsset() { return $this->belongsTo(AudioAsset::class); }
    public function successAudioAsset() { return $this->belongsTo(AudioAsset::class, 'success_audio_asset_id'); }
    public function fallbackAudioAsset() { return $this->belongsTo(AudioAsset::class, 'fallback_audio_asset_id'); }

    public function setRequestPayloadAttribute($value) { $this->attributes['request_payload'] = is_string($value) ? $value : json_encode($value); }
    public function setResultPayloadAttribute($value) { $this->attributes['result_payload'] = is_string($value) ? $value : json_encode($value); }
    public function getRequestPayloadArrayAttribute() { return json_decode((string) $this->request_payload, true) ?: []; }
    public function getResultPayloadArrayAttribute() { return json_decode((string) $this->result_payload, true) ?: []; }

    public function finish($status, array $attributes = [])
    {
        $endedAt = isset($attributes['ended_at']) ? $attributes['ended_at'] : now();
        $startedAt = $this->answered_at ?: $this->started_at ?: $this->requested_at;
        $attributes['status'] = $status;
        $attributes['ended_at'] = $endedAt;
        $attributes['duration_seconds'] = max(0, $startedAt ? $startedAt->diffInSeconds($endedAt) : 0);
        $this->update($attributes);
    }
}
