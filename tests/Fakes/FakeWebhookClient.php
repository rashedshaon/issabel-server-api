<?php
namespace Tests\Fakes;
class FakeWebhookClient extends \App\Services\Webhook\WebhookClient { public $requests=[];public $status=200;public function __construct(){} public function send($url,$body,array $headers,$timeout){$this->requests[]=compact('url','body','headers','timeout');return new \GuzzleHttp\Psr7\Response($this->status,[],'ok');} }
