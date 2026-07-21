<?php
namespace App\Jobs;
use App\Models\AudioAsset;use App\Services\Audio\AudioConversionService;use App\Services\Audio\AsteriskAudioStorageService;use Illuminate\Bus\Queueable;use Illuminate\Contracts\Queue\ShouldQueue;use Illuminate\Foundation\Bus\Dispatchable;use Illuminate\Queue\InteractsWithQueue;use Illuminate\Queue\SerializesModels;
class ConvertAudioJob implements ShouldQueue { use Dispatchable,InteractsWithQueue,Queueable,SerializesModels;private $assetId;public function __construct($assetId){$this->assetId=$assetId;$this->onQueue('audio');}public function handle(AudioConversionService $conversion,AsteriskAudioStorageService $storage){$asset=AudioAsset::findOrFail($this->assetId);$storage->store($conversion->convert($asset));} }
