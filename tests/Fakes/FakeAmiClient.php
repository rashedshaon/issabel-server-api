<?php
namespace Tests\Fakes;
use App\Telephony\Ami\AmiClientInterface;
class FakeAmiClient implements AmiClientInterface { public $actions=[]; public $messages=[]; public function connect(){return $this;} public function login(){return ['Response'=>'Success'];} public function sendAction(array $fields){$this->actions[]=$fields;return ['Response'=>'Success','ActionID'=>isset($fields['ActionID'])?$fields['ActionID']:'fake'];} public function readMessage(){return array_shift($this->messages);} public function ping(){return ['Response'=>'Success','Ping'=>'Pong'];} public function logoff(){return ['Response'=>'Goodbye'];} public function close(){} }
