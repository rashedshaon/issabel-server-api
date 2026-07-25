<?php

namespace App\Telephony\Ami;

use App\Jobs\FinalizeCallJob;
use App\Models\CallEvent;
use App\Models\CallRequest;

class AmiEventListener
{
    public function process(array $event)
    {
        $rawEvent = $event;
        $event = $this->scalarized($event);
        $call = $this->findCall($event);
        CallEvent::create(['call_request_id'=>$call ? $call->id : null,'event_name'=>isset($event['UserEvent']) ? $event['UserEvent'] : (isset($event['Event']) ? $event['Event'] : 'Unknown'),'action_id'=>isset($event['ActionID']) ? $event['ActionID'] : null,'uniqueid'=>isset($event['Uniqueid']) ? $event['Uniqueid'] : null,'linkedid'=>isset($event['Linkedid']) ? $event['Linkedid'] : null,'payload'=>json_encode($this->sanitized($rawEvent)),'occurred_at'=>now()]);
        if (!$call) { return; }
        $updates = array_filter(['asterisk_uniqueid'=>isset($event['Uniqueid']) ? $event['Uniqueid'] : null,'asterisk_linkedid'=>isset($event['Linkedid']) ? $event['Linkedid'] : null], function($value){return $value !== null;});
        $name = isset($event['UserEvent']) ? $event['UserEvent'] : (isset($event['Event']) ? $event['Event'] : '');
        $statuses = ['IssabelApiCallStarted'=>'originating','IssabelApiCallAnswered'=>'answered','IssabelApiAudioStarted'=>'playing_audio','IssabelApiDtmfReceived'=>'input_received','IssabelApiCallbackStarted'=>'callback_ringing','IssabelApiCallbackAnswered'=>'callback_answered'];
        if (isset($statuses[$name])) { $updates['status']=$statuses[$name]; }
        if ($name === 'IssabelApiCallAnswered') { $updates['answered_at']=now(); }
        if ($name === 'IssabelApiDtmfReceived') { $updates['received_user_input']=isset($event['ReceivedInput']) ? $event['ReceivedInput'] : null; $updates['retry_count']=(int)(isset($event['RetryCount']) ? $event['RetryCount'] : 0); }
        if ($name === 'OriginateResponse' && strcasecmp(isset($event['Response'])?$event['Response']:'','Failure')===0) { $updates['status']='originating';$updates['failure_reason']='ORIGINATE_FAILED'; }
        if (in_array($name,['Newstate','Newchannel'],true) && strcasecmp(isset($event['ChannelStateDesc'])?$event['ChannelStateDesc']:'','Ringing')===0) { $updates['status']=$call->type===CallRequest::TYPE_CLICK?'extension_ringing':'destination_ringing'; }
        if ($name === 'Newstate' && strcasecmp(isset($event['ChannelStateDesc'])?$event['ChannelStateDesc']:'','Up')===0) { $updates['status']=$call->type===CallRequest::TYPE_CLICK?'extension_answered':'answered';$updates['answered_at']=$call->answered_at?:now(); }
        if (in_array($name,['DialBegin','Dial'],true)) { $updates['status']=$call->type===CallRequest::TYPE_CLICK&&$call->answered_at?'destination_ringing':$updates['status']??'destination_ringing'; }
        if ($name==='DialEnd'&&!empty($event['DialStatus'])&&strcasecmp($event['DialStatus'],'ANSWER')!==0) { $updates['failure_reason']=strtoupper($event['DialStatus']); }
        if (in_array($name,['BridgeEnter','Bridge'],true)) { $updates['status']='answered';$updates['answered_at']=$call->answered_at?:now(); }
        if (in_array($name,['DTMFEnd','DTMF'],true) && !empty($event['Digit'])) { $updates['status']='input_received';$updates['received_user_input']=$event['Digit']; }
        $call->update($updates);
        if (in_array($name, ['IssabelApiCallCompleted','IssabelApiCallFailed'], true) || $name === 'Hangup' || ($name==='OriginateResponse'&&isset($updates['failure_reason']))) { FinalizeCallJob::dispatch($call->id, $event)->onQueue('telephony'); }
    }

    private function findCall(array $event)
    {
        if (!empty($event['RequestUUID'])) { return CallRequest::where('uuid',$event['RequestUUID'])->first(); }
        foreach (['ActionID'=>'ami_action_id','Linkedid'=>'asterisk_linkedid','Uniqueid'=>'asterisk_uniqueid'] as $key=>$column) { if (!empty($event[$key]) && ($call=CallRequest::where($column,$event[$key])->first())) { return $call; } }
        return null;
    }
    private function scalarized(array $event) { foreach($event as $key=>$value){if(is_array($value)){$event[$key]=count($value)?reset($value):null;}elseif(!is_scalar($value)&&$value!==null){$event[$key]=null;}}return $event; }
    private function sanitized(array $event) { unset($event['Secret'], $event['Password'], $event['Authorization']); return $event; }
}
