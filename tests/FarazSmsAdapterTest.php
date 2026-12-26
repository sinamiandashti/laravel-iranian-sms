<?php

require_once __DIR__ . '/bootstrap.php';

use Tartan\IranianSms\Adapter\FarazSms;
use Tartan\IranianSms\Factory;

class FarazSmsAdapterTest extends PHPUnit_Framework_TestCase {

	public function testConfigDefaultsUseOfficialFarazSmsGateway() {
		$config = require dirname(__DIR__) . '/config/iranian_sms.php';
		$this->assertArrayHasKey('farazsms', $config);
		$this->assertEquals('https://api.farazsms.com', $config['farazsms']['gateway']);
		$this->assertEquals('english', $config['farazsms']['number_format']);
	}

	public function testFactoryCreatesFarazSmsAdapter() {
		$factory = new Factory(null);
		$adapter = $factory->make('farazsms');
		$this->assertInstanceOf('Tartan\\IranianSms\\Adapter\\FarazSms', $adapter);
	}

	public function testAdapterImplementsSendContract() {
		$adapter = new FarazSms();
		$this->assertTrue(method_exists($adapter, 'send'));
		$this->assertTrue(method_exists($adapter, 'sendPattern'));
	}
}
