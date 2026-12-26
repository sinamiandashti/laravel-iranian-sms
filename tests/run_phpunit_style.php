<?php

require __DIR__ . '/bootstrap.php';

if (!class_exists('PHPUnit_Framework_TestCase')) {
	class PHPUnit_Framework_TestCase {
		public function assertArrayHasKey($key, $array) {
			if (!is_array($array) || !array_key_exists($key, $array)) {
				throw new Exception('Failed asserting array has key ' . $key);
			}
		}
		public function assertEquals($expected, $actual) {
			if ($expected != $actual) {
				throw new Exception('Failed asserting equality');
			}
		}
		public function assertInstanceOf($class, $object) {
			if (!($object instanceof $class)) {
				throw new Exception('Failed asserting instance of ' . $class);
			}
		}
		public function assertTrue($condition) {
			if ($condition !== true) {
				throw new Exception('Failed asserting true');
			}
		}
	}
}

require __DIR__ . '/FarazSmsAdapterTest.php';

$test = new FarazSmsAdapterTest();
$methods = array(
	'testConfigDefaultsUseOfficialFarazSmsGateway',
	'testFactoryCreatesFarazSmsAdapter',
	'testAdapterImplementsSendContract',
);

$failed = 0;
foreach ($methods as $method) {
	try {
		$test->$method();
		echo "PASS  {$method}\n";
	} catch (Exception $e) {
		$failed++;
		echo "FAIL  {$method}: " . $e->getMessage() . "\n";
	}
}

echo "\n" . (count($methods) - $failed) . " passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
