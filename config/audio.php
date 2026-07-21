<?php

return [
    'max_download_mb' => (int) env('AUDIO_MAX_DOWNLOAD_MB', 15),
    'download_timeout' => (int) env('AUDIO_DOWNLOAD_TIMEOUT_SECONDS', 20),
    'retention_days' => (int) env('AUDIO_RETENTION_DAYS', 30),
    'ffmpeg' => env('FFMPEG_BINARY', '/usr/bin/ffmpeg'),
    'sox' => env('SOX_BINARY', '/usr/bin/sox'),
    'allowed_domains' => array_values(array_filter(array_map('trim', explode(',', env('AUDIO_ALLOWED_DOMAINS', ''))))),
];
