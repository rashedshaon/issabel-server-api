<?php

namespace App\Telephony\Ami;

class AmiMessageParser
{
    private $buffer = '';

    public function push($bytes)
    {
        $this->buffer .= $bytes;
        $messages = [];
        while (($position = strpos($this->buffer, "\r\n\r\n")) !== false) {
            $frame = substr($this->buffer, 0, $position);
            $this->buffer = substr($this->buffer, $position + 4);
            if ($frame === '' || strpos($frame, 'Asterisk Call Manager/') === 0) {
                continue;
            }
            $message = [];
            foreach (explode("\r\n", $frame) as $line) {
                $separator = strpos($line, ':');
                if ($separator === false) { continue; }
                $key = trim(substr($line, 0, $separator));
                $value = ltrim(substr($line, $separator + 1));
                if (array_key_exists($key, $message)) {
                    $message[$key] = (array) $message[$key];
                    $message[$key][] = $value;
                } else {
                    $message[$key] = $value;
                }
            }
            if ($message) { $messages[] = $message; }
        }
        return $messages;
    }
}
