<?php

namespace App\Jobs;

use App\Models\CallRequest;use App\Services\Audio\AudioDownloadService;use App\Services\Audio\AudioConversionService;use App\Services\Audio\AsteriskAudioStorageService;use App\Telephony\Ami\AmiActionBuilder;use App\Telephony\Ami\AmiClientInterface;use Illuminate\Bus\Queueable;use Illuminate\Contracts\Queue\ShouldQueue;use Illuminate\Foundation\Bus\Dispatchable;use Illuminate\Queue\InteractsWithQueue;use Illuminate\Queue\SerializesModels;use Throwable;

class ProcessDtmfCallbackJob implements ShouldQueue
{
    use Dispatchable,InteractsWithQueue,Queueable,SerializesModels;
    public $tries=3;public $backoff=[10,30];private $callId;
    public function __construct($id){$this->callId=$id;}
    public function handle(AudioDownloadService $download,AudioConversionService $convert,AsteriskAudioStorageService $store,AmiClientInterface $ami,AmiActionBuilder $builder)
    {
        $call=CallRequest::findOrFail($this->callId);$call->update(['status'=>'preparing_audio','started_at'=>$call->started_at?:now(),'failure_reason'=>null]);$payload=$call->request_payload_array;
        try{$asset=$store->store($convert->convert($download->download($payload['audio_url'])));$updates=['audio_asset_id'=>$asset->id,'status'=>'audio_ready','ami_action_id'=>'ISA-'.str_replace('-','',$call->uuid)];foreach(['success_audio_url'=>'success_audio_asset_id','fallback_audio_url'=>'fallback_audio_asset_id'] as $key=>$column){if(!empty($payload[$key])){$updates[$column]=$store->store($convert->convert($download->download($payload[$key])))->id;}}$call->update($updates);$ami->connect();$ami->login();$response=$ami->sendAction($builder->originate($call->fresh(['audioAsset','successAudioAsset','fallbackAudioAsset'])));if(strcasecmp(isset($response['Response'])?$response['Response']:'','Success')!==0){throw new \RuntimeException('AMI rejected originate.');}$call->update(['status'=>'originating']);$ami->logoff();}catch(Throwable $e){$ami->close();throw $e;}
    }
    public function failed(Throwable $e){$call=CallRequest::find($this->callId);if($call){$call->finish('failed',['failure_reason'=>'AUDIO_OR_ORIGINATE_FAILED']);FinalizeCallJob::dispatch($call->id,[])->onQueue('telephony');}}
}
