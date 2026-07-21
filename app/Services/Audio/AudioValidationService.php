<?php

namespace App\Services\Audio;

use InvalidArgumentException;

class AudioValidationService
{
    private $mimeTypes = ['audio/mpeg','audio/wav','audio/x-wav','audio/vnd.wave','audio/ogg','audio/flac','application/ogg'];
    public function validate($path, $originalUrl = null)
    {
        if (!is_file($path) || filesize($path) < 44) { throw new InvalidArgumentException('The downloaded audio is empty or invalid.'); }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!in_array($mime, $this->mimeTypes, true)) { throw new InvalidArgumentException('Unsupported audio content type: '.$mime); }
        if ($originalUrl) { $extension=strtolower(pathinfo((string)parse_url($originalUrl, PHP_URL_PATH), PATHINFO_EXTENSION)); if ($extension && !in_array($extension,['mp3','wav','wave','ogg','oga','flac'],true)) { throw new InvalidArgumentException('Unsupported audio filename extension.'); } }
        return $mime;
    }

    public function validateConvertedWav($path)
    {
        if (!is_file($path) || filesize($path) < 44 || file_get_contents($path, false, null, 0, 4) !== 'RIFF') { throw new InvalidArgumentException('Audio conversion did not produce a valid WAV file.'); }
    }
}
