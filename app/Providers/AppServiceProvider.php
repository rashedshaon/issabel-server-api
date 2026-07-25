<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use App\Telephony\Ami\AmiClient;
use App\Telephony\Ami\AmiClientInterface;
use App\Models\Setting;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->bind(AmiClientInterface::class, AmiClient::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Schema::defaultStringLength(191);
        $this->loadDatabaseSettings();
    }

    private function loadDatabaseSettings()
    {
        $map = [
            'application_timezone'=>['app.timezone','APP_TIMEZONE'],'default_webhook_url'=>['webhooks.default_url','WEBHOOK_DEFAULT_URL'],'webhook_secret'=>['webhooks.secret','WEBHOOK_SECRET'],'webhook_timeout'=>['webhooks.timeout','WEBHOOK_TIMEOUT_SECONDS'],'webhook_retry_attempts'=>['webhooks.max_attempts','WEBHOOK_MAX_ATTEMPTS'],
            'ami_host'=>['telephony.ami.host','ASTERISK_AMI_HOST'],'ami_port'=>['telephony.ami.port','ASTERISK_AMI_PORT'],'ami_username'=>['telephony.ami.username','ASTERISK_AMI_USERNAME'],'ami_enabled'=>['telephony.ami.enabled','ASTERISK_AMI_ENABLED'],'ami_password'=>['telephony.ami.secret','ASTERISK_AMI_SECRET'],'originate_strategy'=>['telephony.originate_strategy','ASTERISK_ORIGINATE_STRATEGY'],'blast_peer'=>['telephony.blast_peer','ASTERISK_BLAST_PEER'],'blast_context'=>['telephony.blast_context','ASTERISK_BLAST_CONTEXT'],'internal_context'=>['telephony.internal_context','ASTERISK_INTERNAL_CONTEXT'],'callback_context'=>['telephony.callback_context','ASTERISK_CALLBACK_CONTEXT'],'default_caller_id'=>['telephony.default_caller_id','ASTERISK_DEFAULT_CALLER_ID'],'dtmf_input_timeout_seconds'=>['telephony.dtmf_input_timeout','DTMF_INPUT_TIMEOUT_SECONDS'],'extension_answer_timeout'=>['telephony.extension_answer_timeout','EXTENSION_ANSWER_TIMEOUT_SECONDS'],'destination_answer_timeout'=>['telephony.destination_answer_timeout','DESTINATION_ANSWER_TIMEOUT_SECONDS'],'maximum_concurrent_calls'=>['telephony.max_concurrent_calls','MAX_CONCURRENT_CALLS'],
            'maximum_audio_download_size'=>['audio.max_download_mb','AUDIO_MAX_DOWNLOAD_MB'],'download_timeout'=>['audio.download_timeout','AUDIO_DOWNLOAD_TIMEOUT_SECONDS'],'ffmpeg_path'=>['audio.ffmpeg','FFMPEG_BINARY'],'sox_path'=>['audio.sox','SOX_BINARY'],'asterisk_sounds_path'=>['telephony.sounds_path','ASTERISK_SOUNDS_PATH'],'audio_retention_days'=>['audio.retention_days','AUDIO_RETENTION_DAYS'],'webhook_private_network_allowance'=>['webhooks.allow_private_networks','WEBHOOK_ALLOW_PRIVATE_NETWORKS'],
        ];
        try {
            if (!Schema::hasTable('settings')) { return; }
            foreach (Setting::whereIn('key', array_keys($map))->get() as $setting) {
                list($configKey,$environmentKey)=$map[$setting->key];
                if (config('settings.environment_overrides.'.$environmentKey, false) || getenv($environmentKey)!==false || array_key_exists($environmentKey,$_ENV) || array_key_exists($environmentKey,$_SERVER)) { continue; }
                $value=$setting->decoded_value;
                if (in_array($value,['true','false'],true)) { $value=$value==='true'; }
                elseif (is_string($value) && ctype_digit($value)) { $value=(int)$value; }
                config([$configKey=>$value]);
            }
        } catch (\Throwable $e) {
            // Installation and Composer discovery must boot before the database exists.
        }
    }
}
