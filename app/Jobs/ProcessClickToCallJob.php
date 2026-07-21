<?php

namespace App\Jobs;

use App\Models\CallRequest;
use App\Telephony\Ami\AmiActionBuilder;
use App\Telephony\Ami\AmiClientInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ProcessClickToCallJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public $tries=3;
    public $backoff=[10,30];
    private $callId;
    public function __construct($callId){$this->callId=$callId;}
    public function handle(AmiClientInterface $ami,AmiActionBuilder $builder)
    {
        $call=CallRequest::findOrFail($this->callId);
        $call->update(['status'=>'originating','started_at'=>$call->started_at?:now(),'ami_action_id'=>'ISA-'.str_replace('-','',$call->uuid),'failure_reason'=>null]);
        try{$ami->connect();$ami->login();$response=$ami->sendAction($builder->originate($call->fresh()));if(strcasecmp(isset($response['Response'])?$response['Response']:'','Success')!==0){throw new \RuntimeException('AMI rejected originate.');}$ami->logoff();}catch(Throwable $e){$ami->close();throw $e;}
    }
    public function failed(Throwable $e){$call=CallRequest::find($this->callId);if($call){$call->finish('failed',['failure_reason'=>'ORIGINATE_FAILED']);FinalizeCallJob::dispatch($call->id,[])->onQueue('telephony');}}
}
