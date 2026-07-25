<?php

namespace App\Telephony\Ami;

use App\Models\CallRequest;
use InvalidArgumentException;

class AmiActionBuilder
{
    public function originate(CallRequest $call)
    {
        $this->assertDigits($call->phone_number, 8, 16, 'phone number');
        $actionId = $call->ami_action_id ?: 'ISA-' . str_replace('-', '', $call->uuid);
        $variables = $this->variables($call);
        if ($call->type === CallRequest::TYPE_CLICK) {
            $this->assertDigits($call->extension, config('telephony.extension_min_length'), config('telephony.extension_max_length'), 'extension');
            $this->assertDigits($call->caller_id, 1, 32, 'caller ID');
            if (config('telephony.originate_strategy') !== 'legacy_blast') { throw new InvalidArgumentException('Unsupported originate strategy.'); }
            $peer = $this->safeIdentifier(config('telephony.blast_peer'));
            $context = $this->safeIdentifier(config('telephony.blast_context'));
            return ['Action'=>'Originate','ActionID'=>$actionId,'Channel'=>'SIP/'.$peer.'/ag-'.$call->extension.'-'.$call->phone_number,'Context'=>$context,'Exten'=>'bl-'.$call->caller_id.'-'.$call->phone_number,'Priority'=>'1','Async'=>'true','Variable'=>$variables];
        }
        $this->assertDigits($call->caller_id, 1, 32, 'caller ID');
        $context = $call->type === CallRequest::TYPE_RVC ? 'issabel-api-rvc' : 'issabel-api-dtmf';
        return ['Action'=>'Originate','ActionID'=>$actionId,'Channel'=>'Local/'.$call->phone_number.'@issabel-api-outbound/n','Context'=>$context,'Exten'=>'s','Priority'=>'1','Async'=>'true','Variable'=>$variables];
    }

    private function variables(CallRequest $call)
    {
        $asset = $call->audioAsset; $success=$call->successAudioAsset; $fallback=$call->fallbackAudioAsset;
        $values = ['__API_REQUEST_UUID'=>$call->uuid,'__EXTERNAL_ID'=>$call->external_id,'__CALL_TYPE'=>$call->type,'__PHONE_NUMBER'=>$call->phone_number,'__SOURCE_EXTENSION'=>$call->extension,'__CALLER_ID'=>$call->caller_id,'__AUDIO_FILE'=>$asset ? $asset->asterisk_name : null,'__SUCCESS_AUDIO_FILE'=>$success?$success->asterisk_name:null,'__FALLBACK_AUDIO_FILE'=>$fallback?$fallback->asterisk_name:null,'__EXPECTED_INPUT'=>$call->expected_user_input,'__CALLBACK_EXTENSION'=>$call->callback_extension,'__MAX_RETRY'=>$call->max_retry,'__INPUT_TIMEOUT'=>config('telephony.dtmf_input_timeout'),'__DESTINATION_ANSWER_TIMEOUT'=>config('telephony.destination_answer_timeout')];
        $pairs = [];
        foreach ($values as $key=>$value) { if ($value !== null && $value !== '') { if (preg_match('/[\r\n,]/', (string)$value)) { throw new InvalidArgumentException('Unsafe AMI variable.'); } $pairs[]=$key.'='.$value; } }
        return implode(',', $pairs);
    }

    private function assertDigits($value, $min, $max, $label) { if (!preg_match('/^[0-9]{'.(int)$min.','.(int)$max.'}$/', (string)$value)) { throw new InvalidArgumentException('Invalid '.$label.'.'); } }
    private function safeIdentifier($value) { if (!preg_match('/^[A-Za-z0-9_-]{1,80}$/', (string)$value)) { throw new InvalidArgumentException('Unsafe telephony configuration.'); } return $value; }
}
