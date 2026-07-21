<?php

namespace App\Services\Audio;

use App\Models\AudioAsset;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class AsteriskAudioStorageService
{
    public function store(AudioAsset $asset)
    {
        $directory=rtrim(config('telephony.sounds_path'),'/\\');if(!is_dir($directory)||!is_writable($directory)){throw new RuntimeException('The configured Asterisk sounds directory is not writable.');}
        $name='isa_'.$asset->uuid; $target=$directory.DIRECTORY_SEPARATOR.$name.'.wav';$source=Storage::disk('local')->path($asset->converted_path);
        if(!copy($source,$target)){throw new RuntimeException('Unable to copy converted audio to the Asterisk sounds directory.');} @chmod($target,0640);
        $asset->update(['asterisk_name'=>'custom/issabel-server-api/'.$name,'status'=>'ready','last_used_at'=>now()]);return $asset->fresh();
    }
}
