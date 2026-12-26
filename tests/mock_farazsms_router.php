<?php

if (php_sapi_name() !== 'cli-server') {
	return;
}

$store = sys_get_temp_dir() . '/farazsms_mock_last_request.json';
$headers = function_exists('getallheaders') ? getallheaders() : array();
$normalized = array();
foreach ($headers as $name => $value) {
	$normalized[$name] = $value;
}
foreach ($_SERVER as $name => $value) {
	if (strpos($name, 'HTTP_') === 0) {
		$headerName = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))));
		if (!isset($normalized[$headerName])) {
			$normalized[$headerName] = $value;
		}
	}
}
if (isset($_SERVER['CONTENT_TYPE']) && !isset($normalized['Content-Type'])) {
	$normalized['Content-Type'] = $_SERVER['CONTENT_TYPE'];
}

$record = array(
	'method' => isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '',
	'uri' => isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '',
	'headers' => $normalized,
	'body' => file_get_contents('php://input'),
);
file_put_contents($store, json_encode($record));

$path = parse_url($record['uri'], PHP_URL_PATH);
$payload = json_decode($record['body'], true);

header('Content-Type: application/json');

if ($path !== '/ws/v1/sms/simple' && $path !== '/ws/v1/sms/pattern') {
	http_response_code(404);
	echo json_encode(array(
		'status' => 'error',
		'message' => 'Not found',
		'data' => null,
	));
	return;
}

$apiKey = '';
foreach ($normalized as $name => $value) {
	if (strtolower($name) === 'api-key') {
		$apiKey = $value;
	}
}

if ($apiKey === '' || $apiKey === 'invalid') {
	http_response_code(401);
	echo json_encode(array(
		'status' => 'error',
		'message' => 'Unauthorized',
		'data' => null,
	));
	return;
}

if ($path === '/ws/v1/sms/simple') {
	if (!is_array($payload) || empty($payload['text']) || empty($payload['recipients']) || empty($payload['line_number'])) {
		http_response_code(422);
		echo json_encode(array(
			'status' => 'error',
			'message' => 'The given data was invalid.',
			'data' => null,
		));
		return;
	}
	http_response_code(200);
	echo json_encode(array(
		'status' => 'success',
		'message' => '',
		'data' => array(
			'id' => 6976329,
			'type' => 'simple',
			'status' => 'in-queue',
			'metadata' => new stdClass(),
			'schedule' => null,
		),
	));
	return;
}

if (!is_array($payload) || empty($payload['code']) || empty($payload['recipient']) || empty($payload['line_number'])) {
	http_response_code(422);
	echo json_encode(array(
		'status' => 'error',
		'message' => 'The given data was invalid.',
		'data' => null,
	));
	return;
}

http_response_code(200);
echo json_encode(array(
	'status' => 'success',
	'message' => '',
	'data' => array(
		'id' => 6976330,
		'type' => 'pattern',
		'status' => 'in-queue',
		'metadata' => new stdClass(),
		'schedule' => null,
	),
));
