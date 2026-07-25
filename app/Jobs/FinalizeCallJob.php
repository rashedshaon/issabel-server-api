<?php

namespace App\Jobs;

use App\Models\CallRequest;
use App\Models\WebhookDelivery;
use App\Services\Webhook\WebhookDispatcher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class FinalizeCallJob implements ShouldQueue
{
    use Dispatchable,InteractsWithQueue,Queueable,SerializesModels;
    private $callId;
    private $event;
    public function __construct($callId,array $event=[]){$this->callId=$callId;$this->event=$event;}

    public function handle(WebhookDispatcher $webhooks)
    {
        $call=CallRequest::findOrFail($this->callId);
        if(!in_array($call->status,CallRequest::FINAL_STATUSES,true)){
            $result=isset($this->event['Result'])?strtolower($this->event['Result']):'';
            $eventName=isset($this->event['UserEvent'])?$this->event['UserEvent']:(isset($this->event['Event'])?$this->event['Event']:'');
            if($eventName==='Hangup'&&!$call->answered_at){$result=$call->failure_reason?:'no_answer';}
            if($eventName==='OriginateResponse'&&strcasecmp(isset($this->event['Response'])?$this->event['Response']:'','Failure')===0){$result='failed';}
            $status=$this->status($result,$eventName);
            $call->finish($status,[
                'hangup_cause'=>isset($this->event['Cause-txt'])?$this->event['Cause-txt']:(isset($this->event['HangupCause'])?$this->event['HangupCause']:null),
                'failure_reason'=>$status==='failed'?(isset($this->event['FailureReason'])?$this->event['FailureReason']:($call->failure_reason?:'CALL_FAILED')):null,
                'received_user_input'=>isset($this->event['ReceivedInput'])?$this->event['ReceivedInput']:$call->received_user_input,
                'retry_count'=>isset($this->event['RetryCount'])?(int)$this->event['RetryCount']:$call->retry_count,
                'callback_status'=>isset($this->event['CallbackStatus'])?$this->event['CallbackStatus']:$call->callback_status,
            ]);
        }
        if(!WebhookDelivery::where('call_request_id',$call->id)->exists()){$webhooks->dispatch($call->fresh());}
    }

    private function status($result,$event)
    {
        if($event==='IssabelApiCallFailed'||in_array(strtoupper($result),['BUSY','CONGESTION','CHANUNAVAIL','DONTCALL','TORTURE','INVALIDARGS'],true)){return 'failed';}
        if(in_array($result,['no_input','invalid_input','no_answer','cancelled','failed'],true)){return $result;}
        return 'completed';
    }
}
