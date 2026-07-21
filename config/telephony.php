<?php

return [
    'ami' => [
        'enabled' => env('ASTERISK_AMI_ENABLED', false),
        'host' => env('ASTERISK_AMI_HOST', '127.0.0.1'),
        'port' => (int) env('ASTERISK_AMI_PORT', 5038),
        'username' => env('ASTERISK_AMI_USERNAME', 'issabel_server_api'),
        'secret' => env('ASTERISK_AMI_SECRET'),
        'connect_timeout' => (int) env('ASTERISK_AMI_CONNECT_TIMEOUT', 5),
        'read_timeout' => (int) env('ASTERISK_AMI_READ_TIMEOUT', 10),
    ],
    'originate_strategy' => env('ASTERISK_ORIGINATE_STRATEGY', 'legacy_blast'),
    'blast_peer' => env('ASTERISK_BLAST_PEER', 'BLAST'),
    'blast_context' => env('ASTERISK_BLAST_CONTEXT', 'FOR-BLAST'),
    'internal_context' => env('ASTERISK_INTERNAL_CONTEXT', 'from-internal'),
    'callback_context' => env('ASTERISK_CALLBACK_CONTEXT', 'from-internal'),
    'default_caller_id' => env('ASTERISK_DEFAULT_CALLER_ID'),
    'sounds_path' => env('ASTERISK_SOUNDS_PATH', '/var/lib/asterisk/sounds/custom/issabel-server-api'),
    'dtmf_input_timeout' => (int) env('DTMF_INPUT_TIMEOUT_SECONDS', 10),
    'extension_answer_timeout' => (int) env('EXTENSION_ANSWER_TIMEOUT_SECONDS', 30),
    'destination_answer_timeout' => (int) env('DESTINATION_ANSWER_TIMEOUT_SECONDS', 45),
    'max_concurrent_calls' => (int) env('MAX_CONCURRENT_CALLS', 5),
    'extension_min_length' => (int) env('EXTENSION_MIN_LENGTH', 2),
    'extension_max_length' => (int) env('EXTENSION_MAX_LENGTH', 10),
    'phone_pattern' => env('PHONE_PATTERN', '/^(?:\\+?880|0)1[3-9][0-9]{8}$/'),
];
