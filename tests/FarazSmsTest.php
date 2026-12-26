<?php

require __DIR__ . '/bootstrap.php';

use Tartan\IranianSms\Adapter\FarazSms;
use Tartan\IranianSms\Factory;

if (php_sapi_name() !== 'cli' || !isset($argv) || realpath($argv[0]) !== realpath(__FILE__)) {
	return;
}

class FarazSmsTestException extends Exception {}

function farazsms_assert($condition, $message) {
	if (!$condition) {
		throw new FarazSmsTestException($message);
	}
}

function farazsms_last_request() {
	$path = sys_get_temp_dir() . '/farazsms_mock_last_request.json';
	farazsms_assert(file_exists($path), 'Mock Faraz SMS server did not record a request');
	$record = json_decode(file_get_contents($path), true);
	farazsms_assert(is_array($record), 'Mock Faraz SMS request record is invalid');
	return $record;
}

function farazsms_header($record, $name) {
	foreach ($record['headers'] as $headerName => $value) {
		if (strtolower($headerName) === strtolower($name)) {
			return $value;
		}
	}
	return null;
}

function farazsms_reset_config($gateway) {
	$config = require dirname(__DIR__) . '/config/iranian_sms.php';
	$config['default'] = 'farazsms';
	$config['farazsms']['gateway'] = $gateway;
	$config['farazsms']['api_key'] = 'test-api-key';
	$config['farazsms']['line_number'] = '50002178584000';
	$config['farazsms']['number_format'] = 'english';
	$GLOBALS['iranian_sms_test_config'] = $config;
}

$passed = 0;
$failed = 0;
$failures = array();

function farazsms_run($name, $callback) {
	global $passed, $failed, $failures;
	try {
		$callback();
		$passed++;
		echo "PASS  {$name}\n";
	} catch (Exception $e) {
		$failed++;
		$failures[] = $name . ': ' . $e->getMessage();
		echo "FAIL  {$name}: " . $e->getMessage() . "\n";
	}
}

$port = 18080 + (getmypid() % 1000);
$gateway = 'http://127.0.0.1:' . $port;
$router = __DIR__ . '/mock_farazsms_router.php';
$log = sys_get_temp_dir() . '/farazsms_mock_server.log';
$command = 'php -S 127.0.0.1:' . $port . ' ' . escapeshellarg($router);
$descriptors = array(
	0 => array('pipe', 'r'),
	1 => array('file', $log, 'w'),
	2 => array('file', $log, 'a'),
);
$process = proc_open($command, $descriptors, $pipes);
farazsms_assert(is_resource($process), 'Unable to start mock Faraz SMS server');
register_shutdown_function(function () use ($process, $port) {
	if (is_resource($process)) {
		proc_terminate($process);
		proc_close($process);
	}
	exec('pkill -f ' . escapeshellarg('php -S 127.0.0.1:' . $port) . ' >/dev/null 2>&1');
});

$ready = false;
for ($i = 0; $i < 50; $i++) {
	$fp = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.1);
	if ($fp) {
		fclose($fp);
		$ready = true;
		break;
	}
	usleep(100000);
}
if (!$ready) {
	proc_terminate($process);
	fwrite(STDERR, "Mock Faraz SMS server failed to start\n");
	exit(1);
}

farazsms_reset_config($gateway);

farazsms_run('config exposes Faraz SMS gateway defaults', function () {
	$config = require dirname(__DIR__) . '/config/iranian_sms.php';
	farazsms_assert(isset($config['farazsms']), 'farazsms config block is missing');
	farazsms_assert($config['farazsms']['gateway'] === 'https://api.farazsms.com', 'default gateway must be https://api.farazsms.com');
	farazsms_assert(array_key_exists('api_key', $config['farazsms']), 'api_key is missing');
	farazsms_assert(array_key_exists('line_number', $config['farazsms']), 'line_number is missing');
	farazsms_assert($config['farazsms']['number_format'] === 'english', 'number_format default must be english');
});

farazsms_run('factory resolves the farazsms adapter', function () {
	$factory = new Factory(null);
	$adapter = $factory->make('farazsms');
	farazsms_assert($adapter instanceof FarazSms, 'factory did not return FarazSms');
});

farazsms_run('factory uses default adapter from config', function () {
	$factory = new Factory(null);
	$adapter = $factory->make();
	farazsms_assert($adapter instanceof FarazSms, 'default factory adapter is not FarazSms');
});

farazsms_run('simple SMS posts the official payload and headers', function () use ($gateway) {
	farazsms_reset_config($gateway);
	$adapter = new FarazSms();
	$id = $adapter->send('09120000000', 'Hello Faraz SMS');
	farazsms_assert($id == 6976329, 'simple SMS did not return the send request id');

	$record = farazsms_last_request();
	farazsms_assert($record['method'] === 'POST', 'simple SMS must use POST');
	farazsms_assert(strpos($record['uri'], '/ws/v1/sms/simple') === 0, 'simple SMS must call /ws/v1/sms/simple');
	farazsms_assert(farazsms_header($record, 'Api-Key') === 'test-api-key', 'Api-Key header is missing or incorrect');
	farazsms_assert(farazsms_header($record, 'Content-Type') === 'application/json', 'Content-Type must be application/json');
	farazsms_assert(farazsms_header($record, 'Accept') === 'application/json', 'Accept must be application/json');

	$body = json_decode($record['body'], true);
	farazsms_assert($body['text'] === 'Hello Faraz SMS', 'text payload mismatch');
	farazsms_assert($body['recipients'] === array('09120000000'), 'recipients payload mismatch');
	farazsms_assert($body['line_number'] === '50002178584000', 'line_number payload mismatch');
	farazsms_assert($body['number_format'] === 'english', 'number_format payload mismatch');
});

farazsms_run('simple SMS normalizes local numbers to 09xxxxxxxxx', function () use ($gateway) {
	farazsms_reset_config($gateway);
	$adapter = new FarazSms();
	$adapter->send('+989120000000', 'Normalized');
	$body = json_decode(farazsms_last_request()['body'], true);
	farazsms_assert($body['recipients'] === array('09120000000'), 'recipient was not normalized');
});

farazsms_run('pattern SMS posts the official payload', function () use ($gateway) {
	farazsms_reset_config($gateway);
	$adapter = new FarazSms();
	$id = $adapter->sendPattern('09120000000', 'otp-code', array('var1' => 'value'));
	farazsms_assert($id == 6976330, 'pattern SMS did not return the send request id');

	$record = farazsms_last_request();
	farazsms_assert($record['method'] === 'POST', 'pattern SMS must use POST');
	farazsms_assert(strpos($record['uri'], '/ws/v1/sms/pattern') === 0, 'pattern SMS must call /ws/v1/sms/pattern');
	farazsms_assert(farazsms_header($record, 'Api-Key') === 'test-api-key', 'Api-Key header is missing or incorrect');

	$body = json_decode($record['body'], true);
	farazsms_assert($body['code'] === 'otp-code', 'pattern code mismatch');
	farazsms_assert($body['recipient'] === '09120000000', 'pattern recipient mismatch');
	farazsms_assert($body['line_number'] === '50002178584000', 'pattern line_number mismatch');
	farazsms_assert($body['number_format'] === 'english', 'pattern number_format mismatch');
	farazsms_assert(isset($body['attributes']['var1']) && $body['attributes']['var1'] === 'value', 'pattern attributes mismatch');
});

farazsms_run('invalid recipient numbers are rejected', function () use ($gateway) {
	farazsms_reset_config($gateway);
	$adapter = new FarazSms();
	$threw = false;
	try {
		$adapter->send('12345', 'Hello');
	} catch (Exception $e) {
		$threw = true;
		farazsms_assert($e->getMessage() === 'Number format is incorrect', 'unexpected invalid-number error');
	}
	farazsms_assert($threw, 'invalid number did not throw');
});

farazsms_run('unauthorized API responses raise an exception', function () use ($gateway) {
	farazsms_reset_config($gateway);
	$GLOBALS['iranian_sms_test_config']['farazsms']['api_key'] = 'invalid';
	$adapter = new FarazSms();
	$threw = false;
	try {
		$adapter->send('09120000000', 'Hello');
	} catch (Exception $e) {
		$threw = true;
	}
	farazsms_assert($threw, 'unauthorized send did not throw');
});

farazsms_run('adapter source uses the official Faraz SMS API host', function () {
	$source = file_get_contents(dirname(__DIR__) . '/src/Adapters/FarazSms.php');
	farazsms_assert(strpos($source, 'https://api.farazsms.com') !== false, 'adapter must default to https://api.farazsms.com');
	farazsms_assert(strpos($source, '/ws/v1/sms/simple') !== false, 'adapter must call /ws/v1/sms/simple');
	farazsms_assert(strpos($source, '/ws/v1/sms/pattern') !== false, 'adapter must call /ws/v1/sms/pattern');
	farazsms_assert(strpos($source, 'Api-Key:') !== false, 'adapter must send the Api-Key header');
});

echo "\n{$passed} passed, {$failed} failed\n";
if ($failed > 0) {
	exit(1);
}
