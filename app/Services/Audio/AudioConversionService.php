<?php

namespace App\Services\Audio;

use App\Models\AudioAsset;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;

class AudioConversionService
{
    private $validator;
    public function __construct(AudioValidationService $validator){$this->validator=$validator;}
    public function convert(AudioAsset $asset)
    {
        if($asset->status==='ready'&&$asset->converted_path&&Storage::disk('local')->exists($asset->converted_path)){return $asset;}
        $source=Storage::disk('local')->path($asset->source_path); $relative='telephony/converted/'.$asset->uuid.'.wav'; $target=Storage::disk('local')->path($relative); if(!is_dir(dirname($target))){mkdir(dirname($target),0750,true);}
        $binary=null;$arguments=[];
        if(is_file(config('audio.ffmpeg'))){$binary=config('audio.ffmpeg');$arguments=[$binary,'-nostdin','-y','-i',$source,'-ac','1','-ar','8000','-sample_fmt','s16',$target];}
        elseif(is_file(config('audio.sox'))){$binary=config('audio.sox');$arguments=[$binary,'-t',$this->validator->audioTypeForMime($asset->mime_type),$source,'-c','1','-r','8000','-b','16',$target];}
        else{throw new RuntimeException('Neither configured ffmpeg nor sox binary is installed.');}
        $process=new Process($arguments);$process->setTimeout(120);$process->run();if(!$process->isSuccessful()){if(is_file($target)){unlink($target);}throw new RuntimeException('Audio conversion failed: '.substr($process->getErrorOutput(),0,500));}
        $this->validator->validateConvertedWav($target);$asset->update(['converted_path'=>$relative,'status'=>'converted']);return $asset->fresh();
    }
}
