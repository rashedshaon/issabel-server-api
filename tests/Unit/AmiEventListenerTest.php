<?php

namespace Tests\Unit;

use App\Models\ApiClient;
use App\Models\CallRequest;
use App\Telephony\Ami\AmiEventListener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AmiEventListenerTest extends TestCase
{
    use RefreshDatabase;

    public function test_duplicate_ami_headers_are_scalarized_for_persistence()
    {
        $client=ApiClient::create(['name'=>'AMI test','rate_limit_per_minute'=>60,'is_active'=>true]);
        $call=CallRequest::create(['uuid'=>'00000000-0000-0000-0000-000000000099','api_client_id'=>$client->id,'external_id'=>'RVC-AMI-1','type'=>CallRequest::TYPE_RVC,'phone_number'=>'01700000000','status'=>'originating','requested_at'=>now()]);

        (new AmiEventListener())->process(['Event'=>'UserEvent','UserEvent'=>'IssabelApiCallStarted','RequestUUID'=>$call->uuid,'Uniqueid'=>['1753450000.1','1753450000.1'],'Linkedid'=>['1753450000.1','1753450000.1']]);

        $this->assertDatabaseHas('call_events',['call_request_id'=>$call->id,'uniqueid'=>'1753450000.1','linkedid'=>'1753450000.1']);
        $this->assertSame('1753450000.1',$call->fresh()->asterisk_uniqueid);
        $this->assertStringContainsString('"Uniqueid":["1753450000.1","1753450000.1"]',$call->events()->first()->payload);
    }
}
