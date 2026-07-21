<?php

namespace App\Telephony\Ami;

class AmiConnection
{
    private $stream;

    public function open($host, $port, $connectTimeout, $readTimeout)
    {
        $errno = 0; $error = '';
        $stream = @stream_socket_client('tcp://' . $host . ':' . $port, $errno, $error, $connectTimeout, STREAM_CLIENT_CONNECT);
        if (!$stream) { throw new AmiException('AMI connection failed: ' . $error, $errno); }
        stream_set_timeout($stream, $readTimeout);
        stream_set_blocking($stream, true);
        $this->stream = $stream;
        return $this;
    }

    public function write($payload)
    {
        if (!is_resource($this->stream)) { throw new AmiException('AMI is not connected.'); }
        $length = strlen($payload); $written = 0;
        while ($written < $length) {
            $count = @fwrite($this->stream, substr($payload, $written));
            if ($count === false || $count === 0) { throw new AmiException('AMI socket write failed.'); }
            $written += $count;
        }
    }

    public function read($length = 8192)
    {
        if (!is_resource($this->stream)) { throw new AmiException('AMI is not connected.'); }
        $data = @fread($this->stream, $length);
        if ($data === false) { throw new AmiException('AMI socket read failed.'); }
        $meta = stream_get_meta_data($this->stream);
        if ($data === '' && !empty($meta['timed_out'])) { return null; }
        if ($data === '' && !empty($meta['eof'])) { throw new AmiException('AMI disconnected.'); }
        return $data;
    }

    public function close() { if (is_resource($this->stream)) { fclose($this->stream); } $this->stream = null; }
}
