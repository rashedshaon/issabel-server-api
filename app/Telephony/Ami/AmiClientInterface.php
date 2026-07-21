<?php
namespace App\Telephony\Ami;
interface AmiClientInterface { public function connect(); public function login(); public function sendAction(array $fields); public function readMessage(); public function ping(); public function logoff(); public function close(); }
