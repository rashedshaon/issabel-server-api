<?php

namespace App\Services\Audio;

use App\Models\AudioAsset;
use App\Services\Network\UrlSecurityService;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AudioDownloadService
{
    private $security; private $validator;
    public function __construct(UrlSecurityService $security, AudioValidationService $validator) { $this->security=$security; $this->validator=$validator; }

    public function download($url)
    {
        $client = new Client(['timeout'=>config('audio.download_timeout'),'connect_timeout'=>min(10,config('audio.download_timeout')),'http_errors'=>false,'verify'=>true]);
        $current=$url; $max=(int)config('audio.max_download_mb')*1024*1024;
        for($redirects=0;$redirects<=5;$redirects++) {
            $this->security->assertAllowed($current, false, config('audio.allowed_domains'));
            $response=$client->request('GET',$current,['allow_redirects'=>false,'headers'=>['Accept'=>'audio/*','User-Agent'=>'Issabel-Server-API/1.0']]);
            $status=$response->getStatusCode();
            if(in_array($status,[301,302,303,307,308],true)) { $location=$response->getHeaderLine('Location'); if(!$location){throw new InvalidArgumentException('Audio redirect has no location.');} $current=$this->absoluteUrl($current,$location); continue; }
            if($status<200||$status>=300){throw new InvalidArgumentException('Audio download returned HTTP '.$status.'.');}
            $declared=(int)$response->getHeaderLine('Content-Length'); if($declared>$max){throw new InvalidArgumentException('Audio download exceeds the maximum size.');}
            $bytes=(string)$response->getBody(); if(strlen($bytes)>$max){throw new InvalidArgumentException('Audio download exceeds the maximum size.');}
            $sha=hash('sha256',$bytes); $existing=AudioAsset::where('sha256',$sha)->first();
            if($existing&&($existing->status==='ready'||($existing->source_path&&Storage::disk('local')->exists($existing->source_path)))){$existing->update(['last_used_at'=>now()]);return $existing;}
            $uuid=$existing?$existing->uuid:(string)Str::uuid(); $relative='telephony/source/'.$uuid.'.bin'; Storage::disk('local')->put($relative,$bytes); $path=Storage::disk('local')->path($relative);
            try{
                $mime=$this->validator->validate($path,$current);
                $typedRelative='telephony/source/'.$uuid.'.'.$this->validator->audioTypeForMime($mime);
                if(!Storage::disk('local')->move($relative,$typedRelative)){throw new \RuntimeException('Unable to store the downloaded audio with its detected type.');}
                $relative=$typedRelative;
            }catch(\Throwable $e){Storage::disk('local')->delete($relative);throw $e;}
            $attributes=['source_url'=>$url,'sha256'=>$sha,'source_path'=>$relative,'converted_path'=>null,'asterisk_name'=>null,'mime_type'=>$mime,'size_bytes'=>strlen($bytes),'status'=>'downloaded','failure_reason'=>null,'last_used_at'=>now()];
            if($existing){$existing->update($attributes);return $existing->fresh();}
            return AudioAsset::create(array_merge(['uuid'=>$uuid],$attributes));
        }
        throw new InvalidArgumentException('Too many audio redirects.');
    }

    private function absoluteUrl($base,$location){if(preg_match('#^https://#i',$location)){return $location;} $parts=parse_url($base); if(strpos($location,'//')===0){return 'https:'.$location;} return 'https://'.$parts['host'].(isset($parts['port'])?':'.$parts['port']:'').'/'.ltrim($location,'/');}
}
