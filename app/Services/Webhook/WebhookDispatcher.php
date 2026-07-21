<?php
namespace App\Services\Webhook;
use App\Jobs\DispatchWebhookJob;
use App\Models\CallRequest;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use Illuminate\Support\Str;
class WebhookDispatcher { private $factory; public function __construct(WebhookPayloadFactory $factory){$this->factory=$factory;} public function dispatch(CallRequest $call){$payload=$this->factory->make($call);$endpoint=WebhookEndpoint::where('api_client_id',$call->api_client_id)->where('is_enabled',true)->first();if($endpoint&&!$this->accepts($endpoint,$payload['event'])){$endpoint=null;}$endpoint=$endpoint?:WebhookEndpoint::whereNull('api_client_id')->where('is_enabled',true)->first();if($endpoint&&!$this->accepts($endpoint,$payload['event'])){return null;}$url=$endpoint?$endpoint->url:config('webhooks.default_url');if(!$url){return null;}$eventUuid=(string)Str::uuid();$delivery=WebhookDelivery::create(['event_uuid'=>$eventUuid,'call_request_id'=>$call->id,'webhook_endpoint_id'=>$endpoint?$endpoint->id:null,'event_name'=>$payload['event'],'url'=>$url,'payload'=>json_encode($payload,JSON_UNESCAPED_SLASHES),'status'=>'pending']);DispatchWebhookJob::dispatch($delivery->id)->onQueue('webhooks');return $delivery;}private function accepts(WebhookEndpoint $endpoint,$event){$events=array_values(array_filter(array_map('trim',preg_split('/[\r\n,]+/',(string)$endpoint->events))));return !$events||in_array($event,$events,true);} }
