<?php
namespace App\Console\Commands;
use App\Telephony\Ami\AmiClientInterface;use Illuminate\Console\Command;
class AsteriskTestConnectionCommand extends Command { protected $signature='asterisk:test-connection';protected $description='Test AMI TCP, authentication, and Ping';public function handle(AmiClientInterface $ami){try{$ami->connect();$ami->login();$response=$ami->ping();$ami->logoff();$this->info('AMI authentication and Ping succeeded: '.(isset($response['Ping'])?$response['Ping']:'success'));return 0;}catch(\Throwable $e){$this->error('AMI test failed: '.$e->getMessage());return 1;}} }
