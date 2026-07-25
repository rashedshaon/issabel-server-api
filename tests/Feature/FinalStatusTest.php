<?php

namespace Tests\Feature;

use App\Jobs\FinalizeCallJob;
use App\Models\ApiClient;
use App\Models\CallRequest;
use App\Services\Webhook\WebhookDispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class FinalStatusTest extends TestCase
{
    use RefreshDatabase;

    private function makeCall($type = 'dtmf_callback')
    {
        $client = ApiClient::create(['name'=>'x','rate_limit_per_minute'=>60,'is_active'=>true]);
        return CallRequest::create([
            'uuid'=>(string) Str::uuid(),
            'api_client_id'=>$client->id,
            'external_id'=>(string) Str::uuid(),
            'type'=>$type,
            'phone_number'=>'01700000000',
            'expected_user_input'=>'1',
            'callback_extension'=>'101',
            'callback_status'=>'not_attempted',
            'max_retry'=>2,
            'status'=>'waiting_for_input',
            'requested_at'=>now()->subSeconds(20),
            'started_at'=>now()->subSeconds(20),
        ]);
    }

    public function test_no_input_and_invalid_input_are_finalized_with_duration()
    {
        $dispatcher=Mockery::mock(WebhookDispatcher::class);
        $dispatcher->shouldReceive('dispatch')->twice();
        $call=$this->makeCall();
        (new FinalizeCallJob($call->id,['Result'=>'no_input','RetryCount'=>'0']))->handle($dispatcher);
        $this->assertSame('no_input',$call->fresh()->status);
        $this->assertGreaterThanOrEqual(20,$call->fresh()->duration_seconds);
        $call2=$this->makeCall();
        (new FinalizeCallJob($call2->id,['Result'=>'invalid_input','RetryCount'=>'2','ReceivedInput'=>'3']))->handle($dispatcher);
        $this->assertSame('invalid_input',$call2->fresh()->status);
        $this->assertSame(2,$call2->fresh()->retry_count);
    }

    public function test_congestion_on_an_unanswered_hangup_is_finalized_as_failed()
    {
        $dispatcher=Mockery::mock(WebhookDispatcher::class);
        $dispatcher->shouldReceive('dispatch')->once();
        $call=$this->makeCall('rvc');
        $call->update(['status'=>'destination_ringing','failure_reason'=>'CONGESTION']);

        (new FinalizeCallJob($call->id,['Event'=>'Hangup','Cause-txt'=>'Call Rejected']))->handle($dispatcher);

        $this->assertSame('failed',$call->fresh()->status);
        $this->assertSame('CONGESTION',$call->fresh()->failure_reason);
        $this->assertSame('Call Rejected',$call->fresh()->hangup_cause);
    }
}
