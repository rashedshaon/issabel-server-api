<?php
namespace Tests\Unit;
use App\Telephony\Ami\AmiMessageParser;use PHPUnit\Framework\TestCase;
class AmiMessageParserTest extends TestCase { public function test_parses_partial_and_multiple_messages(){$parser=new AmiMessageParser();$this->assertSame([],$parser->push("Event: Hang"));$messages=$parser->push("up\r\nUniqueid: 1\r\n\r\nEvent: DTMFEnd\r\nDigit: 1\r\n\r\n");$this->assertCount(2,$messages);$this->assertSame('Hangup',$messages[0]['Event']);$this->assertSame('1',$messages[1]['Digit']);}public function test_duplicate_headers_are_preserved(){$parser=new AmiMessageParser();$message=$parser->push("Response: Follows\r\nOutput: one\r\nOutput: two\r\n\r\n")[0];$this->assertSame(['one','two'],$message['Output']);} }
