<?php

namespace Tests\Unit;

use App\Services\Audio\AudioValidationService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class AudioValidationServiceTest extends TestCase
{
    /** @dataProvider supportedMimeTypes */
    public function test_it_maps_supported_mime_types_to_audio_types($mime, $type)
    {
        $this->assertSame($type, (new AudioValidationService())->audioTypeForMime($mime));
    }

    public function supportedMimeTypes()
    {
        return [
            ['audio/mpeg', 'mp3'],
            ['audio/mp3', 'mp3'],
            ['audio/wav', 'wav'],
            ['audio/x-wav', 'wav'],
            ['audio/wave', 'wav'],
            ['audio/vnd.wave', 'wav'],
            ['audio/ogg', 'ogg'],
            ['application/ogg', 'ogg'],
            ['audio/flac', 'flac'],
            ['audio/x-flac', 'flac'],
        ];
    }

    public function test_it_rejects_an_unsupported_mime_type()
    {
        $this->expectException(InvalidArgumentException::class);
        (new AudioValidationService())->audioTypeForMime('audio/aac');
    }
}
