<?php

spl_autoload_register(function ($class) {
	$prefix = 'Tartan\\IranianSms\\';
	if (strpos($class, $prefix) !== 0) {
		return;
	}
	$relative = str_replace('\\', '/', substr($class, strlen($prefix)));
	$candidates = array(
		dirname(__DIR__) . '/src/' . $relative . '.php',
		dirname(__DIR__) . '/src/' . str_replace('Adapter/', 'Adapters/', $relative) . '.php',
		dirname(__DIR__) . '/src/' . str_replace('Facades/', 'Facedes/', $relative) . '.php',
	);
	if ($class === 'Tartan\\IranianSms\\Adapter\\AdapterApstract') {
		$candidates[] = dirname(__DIR__) . '/src/Adapters/AbstractAdapter.php';
	}
	foreach ($candidates as $file) {
		if (file_exists($file)) {
			require $file;
			return;
		}
	}
});

if (!function_exists('config')) {
	function config($key = null, $default = null) {
		$items = array(
			'iranian_sms' => isset($GLOBALS['iranian_sms_test_config']) ? $GLOBALS['iranian_sms_test_config'] : array(),
		);
		if ($key === null) {
			return $items;
		}
		$segments = explode('.', $key);
		$value = $items;
		foreach ($segments as $segment) {
			if (!is_array($value) || !array_key_exists($segment, $value)) {
				return $default;
			}
			$value = $value[$segment];
		}
		return $value;
	}
}

if (!function_exists('env')) {
	function env($key, $default = null) {
		return $default;
	}
}

$GLOBALS['iranian_sms_test_config'] = require dirname(__DIR__) . '/config/iranian_sms.php';
