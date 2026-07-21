<?php

namespace App\Telephony\Ami;

class AmiClient implements AmiClientInterface
{
    private $connection;
    private $parser;
    private $messages = [];
    private $inbox = [];

    public function __construct(AmiConnection $connection = null, AmiMessageParser $parser = null)
    {
        $this->connection = $connection ?: new AmiConnection();
        $this->parser = $parser ?: new AmiMessageParser();
    }

    public function connect()
    {
        $this->connection->open(config('telephony.ami.host'), config('telephony.ami.port'), config('telephony.ami.connect_timeout'), config('telephony.ami.read_timeout'));
        $this->connection->read();
        return $this;
    }

    public function login()
    {
        $response = $this->sendAction(['Action'=>'Login','Username'=>config('telephony.ami.username'),'Secret'=>config('telephony.ami.secret'),'Events'=>'on']);
        if (strcasecmp(isset($response['Response']) ? $response['Response'] : '', 'Success') !== 0) { throw new AmiException('AMI authentication failed.'); }
        return $response;
    }

    public function sendAction(array $fields)
    {
        if (empty($fields['ActionID'])) { $fields['ActionID'] = $this->actionId(); }
        $payload = '';
        foreach ($fields as $key => $value) {
            if (!preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', (string) $key) || preg_match('/[\r\n]/', (string) $value)) { throw new AmiException('Unsafe AMI field.'); }
            $payload .= $key . ': ' . $value . "\r\n";
        }
        $this->connection->write($payload . "\r\n");
        while (true) {
            $message = $this->readFromSocket();
            if ($message === null) { continue; }
            if (isset($message['Response']) && (!isset($message['ActionID']) || $message['ActionID'] === $fields['ActionID'])) { return $message; }
            $this->messages[] = $message;
        }
    }

    public function readMessage()
    {
        if ($this->messages) { return array_shift($this->messages); }
        return $this->readFromSocket();
    }

    private function readFromSocket()
    {
        if ($this->inbox) { return array_shift($this->inbox); }
        while (true) {
            $bytes = $this->connection->read();
            if ($bytes === null) { return null; }
            $parsed = $this->parser->push($bytes);
            if ($parsed) { $this->inbox = array_merge($this->inbox, $parsed); return array_shift($this->inbox); }
        }
    }

    public function ping() { return $this->sendAction(['Action'=>'Ping']); }
    public function logoff() { try { return $this->sendAction(['Action'=>'Logoff']); } finally { $this->close(); } }
    public function close() { $this->connection->close(); }
    private function actionId() { return 'ISA-' . bin2hex(random_bytes(12)); }
}
