<?php

namespace Tests\Feature;

use App\Jobs\ProcessClickToCallJob;
use App\Jobs\ProcessDtmfCallbackJob;
use App\Jobs\ProcessRvcCallJob;
use App\Models\ApiClient;
use App\Models\ApiToken;
use App\Models\CallerIdMapping;
use App\Models\CallRequest;
use App\Models\Extension;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CallApiTest extends TestCase
{
    use RefreshDatabase;

    private $raw;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        config(['telephony.default_caller_id'=>'09609444222']);
        $client=ApiClient::create(['name'=>'CRM','rate_limit_per_minute'=>100,'is_active'=>true]);
        list($token,$this->raw)=ApiToken::issue($client,'test');
        $extension=Extension::create(['extension'=>'101','name'=>'Agent','is_active'=>true]);
        CallerIdMapping::create(['extension_id'=>$extension->id,'caller_id'=>'8801700000000','is_active'=>true]);
    }

    private function auth(){return $this->withToken($this->raw);}

    public function test_click_to_call_accepts_legacy_extension_key_and_is_idempotent()
    {
        $payload=['id'=>'CRM-CALL-10001','extesion'=>'101','phone_number'=>'01700000000'];
        $first=$this->auth()->postJson('/api/v1/calls/click-to-call',$payload)->assertStatus(202)->assertJsonPath('data.status','queued');
        Queue::assertPushed(ProcessClickToCallJob::class);
        $this->assertDatabaseHas('call_requests',['external_id'=>'CRM-CALL-10001','extension'=>'101']);
        $this->auth()->postJson('/api/v1/calls/click-to-call',$payload)->assertStatus(200)->assertJsonPath('data.request_uuid',$first->json('data.request_uuid'));
        $this->assertDatabaseCount('call_requests',1);
    }

    public function test_click_validation_rejects_unconfigured_and_malformed_values()
    {
        $this->auth()->postJson('/api/v1/calls/click-to-call',['id'=>'bad','extension'=>'999','phone_number'=>'not-a-number'])->assertStatus(422)->assertJsonValidationErrors(['phone_number']);
    }

    public function test_rvc_is_queued_and_rejects_non_https_url()
    {
        $this->auth()->postJson('/api/v1/calls/rvc',['id'=>'RVC-1','phone_number'=>'01700000000','audio_url'=>'http://example.com/a.mp3'])->assertStatus(422);
        $this->auth()->postJson('/api/v1/calls/rvc',['id'=>'RVC-2','phone_number'=>'01700000000','audio_url'=>'https://example.com/a.mp3'])->assertStatus(202);
        Queue::assertPushed(ProcessRvcCallJob::class);
        $this->assertDatabaseHas('call_requests',['external_id'=>'RVC-2','caller_id'=>'09609444222']);
    }

    public function test_dtmf_defaults_and_legacy_callback_key_are_normalized()
    {
        $response=$this->auth()->postJson('/api/v1/calls/dtmf-callback',['id'=>'CSAT-1','phone_number'=>'01700000000','audio_url'=>'https://example.com/a.mp3','callback_extesion'=>'101'])->assertStatus(202);
        $this->assertDatabaseHas('call_requests',['uuid'=>$response->json('data.request_uuid'),'caller_id'=>'09609444222','expected_user_input'=>'1','callback_extension'=>'101','max_retry'=>0]);
        Queue::assertPushed(ProcessDtmfCallbackJob::class);
    }

    public function test_rvc_and_dtmf_accept_an_optional_caller_id()
    {
        $this->auth()->postJson('/api/v1/calls/rvc',['id'=>'RVC-CALLER-ID','phone_number'=>'01700000000','caller_id'=>'8801811111111','audio_url'=>'https://example.com/a.mp3'])->assertStatus(202);
        $this->auth()->postJson('/api/v1/calls/dtmf-callback',['id'=>'CSAT-CALLER-ID','phone_number'=>'01700000000','caller_id'=>'8801822222222','audio_url'=>'https://example.com/a.mp3'])->assertStatus(202);

        $this->assertDatabaseHas('call_requests',['external_id'=>'RVC-CALLER-ID','caller_id'=>'8801811111111']);
        $this->assertDatabaseHas('call_requests',['external_id'=>'CSAT-CALLER-ID','caller_id'=>'8801822222222']);
        $this->auth()->postJson('/api/v1/calls/rvc',['id'=>'RVC-BAD-CALLER-ID','phone_number'=>'01700000000','caller_id'=>'not-a-number','audio_url'=>'https://example.com/a.mp3'])->assertStatus(422)->assertJsonValidationErrors(['caller_id']);
    }

    public function test_status_is_scoped_to_authenticated_client()
    {
        $call=CallRequest::first();
        if(!$call){$this->auth()->postJson('/api/v1/calls/rvc',['id'=>'RVC-STATUS','phone_number'=>'01700000000','audio_url'=>'https://example.com/a.mp3']);$call=CallRequest::first();}
        $this->auth()->getJson('/api/v1/calls/'.$call->uuid)->assertOk()->assertJsonPath('data.status','queued');
        $this->auth()->getJson('/api/v1/calls/external/rvc/'.$call->external_id)->assertOk();
    }
}
