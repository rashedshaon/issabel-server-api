<?php
namespace Tests\Fakes;
class FakeAmiEventListener { public $events=[]; public function process(array $event){$this->events[]=$event;} }
