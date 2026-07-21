<?php
namespace App\Jobs;
use App\Models\WebhookDelivery;use Illuminate\Bus\Queueable;use Illuminate\Contracts\Queue\ShouldQueue;use Illuminate\Foundation\Bus\Dispatchable;use Illuminate\Queue\InteractsWithQueue;use Illuminate\Queue\SerializesModels;
class RetryWebhookJob implements ShouldQueue { use Dispatchable,InteractsWithQueue,Queueable,SerializesModels;private $deliveryId;public function __construct($id){$this->deliveryId=$id;}public function handle(){if(WebhookDelivery::where('id',$this->deliveryId)->where('status','!=','delivered')->exists()){DispatchWebhookJob::dispatch($this->deliveryId)->onQueue('webhooks');}} }
