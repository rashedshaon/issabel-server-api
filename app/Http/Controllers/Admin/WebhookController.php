<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;use App\Jobs\DispatchWebhookJob;use App\Models\WebhookDelivery;use Illuminate\Http\Request;
class WebhookController extends Controller { public function resend(Request $request,WebhookDelivery $delivery){$delivery->update(['status'=>'pending','next_attempt_at'=>null]);DispatchWebhookJob::dispatch($delivery->id)->onQueue('webhooks');return back()->with('status','Webhook resend queued.');} }
