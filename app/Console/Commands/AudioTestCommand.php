<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;use Symfony\Component\Process\Process;
class AudioTestCommand extends Command { protected $signature='audio:test';protected $description='Verify configured audio conversion tools';public function handle(){$found=false;foreach(['ffmpeg'=>config('audio.ffmpeg'),'sox'=>config('audio.sox')] as $name=>$path){if(!is_file($path)){$this->warn($name.': not found at configured path');continue;}$process=new Process([$path,'--version']);$process->setTimeout(10);$process->run();$this->line($name.': '.($process->isSuccessful()?'OK':'FAILED'));$found=$found||$process->isSuccessful();}return $found?0:1;} }
