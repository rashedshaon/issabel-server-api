<?php
namespace Tests\Fakes;
use App\Models\AudioAsset;
class FakeAudioConversionService { public function convert(AudioAsset $asset){$asset->update(['converted_path'=>'telephony/converted/'.$asset->uuid.'.wav','asterisk_name'=>'custom/issabel-server-api/isa_'.$asset->uuid,'status'=>'ready']);return $asset->fresh();} }
