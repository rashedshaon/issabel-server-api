<?php
namespace App\Jobs;
use App\Models\AudioAsset;use Illuminate\Bus\Queueable;use Illuminate\Contracts\Queue\ShouldQueue;use Illuminate\Foundation\Bus\Dispatchable;use Illuminate\Queue\InteractsWithQueue;use Illuminate\Queue\SerializesModels;use Illuminate\Support\Facades\Storage;
class CleanupAudioJob implements ShouldQueue { use Dispatchable,InteractsWithQueue,Queueable,SerializesModels;public function handle(){AudioAsset::where('last_used_at','<',now()->subDays(config('audio.retention_days')))->whereDoesntHave('calls')->chunkById(100,function($assets){foreach($assets as $asset){foreach([$asset->source_path,$asset->converted_path] as $path){if($path){Storage::disk('local')->delete($path);}}$asset->delete();}});} }
