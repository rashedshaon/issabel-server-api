<?php

namespace App\Services\Audio;

use InvalidArgumentException;

class AudioValidationService
{
    private $audioTypes = [
        'audio/mpeg' => 'mp3',
        'audio/mp3' => 'mp3',
        'audio/wav' => 'wav',
        'audio/x-wav' => 'wav',
        'audio/wave' => 'wav',
        'audio/vnd.wave' => 'wav',
        'audio/ogg' => 'ogg',
        'application/ogg' => 'ogg',
        'audio/flac' => 'flac',
        'audio/x-flac' => 'flac',
    ];

    public function validate($path, $originalUrl = null)
    {
        if (!is_file($path) || filesize($path) < 44) { throw new InvalidArgumentException('The downloaded audio is empty or invalid.'); }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $this->audioTypeForMime($mime);
        if ($originalUrl) { $extension=strtolower(pathinfo((string)parse_url($originalUrl, PHP_URL_PATH), PATHINFO_EXTENSION)); if ($extension && !in_array($extension,['mp3','wav','wave','ogg','oga','flac'],true)) { throw new InvalidArgumentException('Unsupported audio filename extension.'); } }
        return $mime;
    }

    public function audioTypeForMime($mime)
    {
        $mime = strtolower(trim((string)$mime));
        if (!isset($this->audioTypes[$mime])) { throw new InvalidArgumentException('Unsupported audio content type: '.$mime); }

        return $this->audioTypes[$mime];
    }

    public function validateConvertedWav($path)
    {
        if (!is_file($path) || filesize($path) < 44 || file_get_contents($path, false, null, 0, 4) !== 'RIFF') { throw new InvalidArgumentException('Audio conversion did not produce a valid WAV file.'); }
    }
}
