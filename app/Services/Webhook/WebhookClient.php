<?php
namespace App\Services\Webhook;
use App\Services\Network\UrlSecurityService;
use GuzzleHttp\Client;
class WebhookClient { private $security; public function __construct(UrlSecurityService $security){$this->security=$security;} public function send($url,$body,array $headers,$timeout){$this->security->assertAllowed($url,(bool)config('webhooks.allow_private_networks'));$client=new Client(['timeout'=>$timeout,'connect_timeout'=>min(5,$timeout),'http_errors'=>false,'allow_redirects'=>false,'verify'=>true]);return $client->request('POST',$url,['body'=>$body,'headers'=>$headers]);} }
