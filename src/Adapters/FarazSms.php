<?php

namespace Tartan\IranianSms\Adapter;

class FarazSms extends AdapterApstract implements AdapterInterface {

	public $gateway_url;
	private $credential = [
		'api_key' => '',
	];
	public $line_number;
	public $number_format = 'english';

	public $debug = false;

	public function __construct() {
		$gateway = config('iranian_sms.farazsms.gateway');
		$this->gateway_url = $gateway ? rtrim($gateway, '/') : 'https://api.farazsms.com';
		$this->credential['api_key'] = config('iranian_sms.farazsms.api_key');
		$this->line_number = config('iranian_sms.farazsms.line_number');
		$numberFormat = config('iranian_sms.farazsms.number_format');
		$this->number_format = $numberFormat ? $numberFormat : 'english';
	}

	public function send(String $number, String $text) {

		$recipient = $this->normalizeRecipient($number);

		$payload = array(
			'text' => $text,
			'recipients' => array($recipient),
			'line_number' => $this->line_number,
			'number_format' => $this->number_format,
		);

		$result = $this->execute($this->endpoint('/ws/v1/sms/simple'), $payload);
		if ($result && isset($result->data) && isset($result->data->id) && $result->data->id > 0) {
			return $result->data->id;
		}

		throw new \Exception("SMS cannot be send!");
	}

	public function sendPattern(String $number, String $code, array $attributes = array()) {

		$recipient = $this->normalizeRecipient($number);

		$payload = array(
			'code' => $code,
			'attributes' => (object) $attributes,
			'recipient' => $recipient,
			'line_number' => $this->line_number,
			'number_format' => $this->number_format,
		);

		$result = $this->execute($this->endpoint('/ws/v1/sms/pattern'), $payload);
		if ($result && isset($result->data) && isset($result->data->id) && $result->data->id > 0) {
			return $result->data->id;
		}

		throw new \Exception("SMS cannot be send!");
	}

	protected function normalizeRecipient($number) {
		$number = $this->filterNumber($number);
		$digits = preg_replace('/\D+/', '', $number);
		return '0' . substr($digits, -10);
	}

	protected function endpoint($path) {
		return $this->gateway_url . $path;
	}

	protected function execute($url, $data = null) {

		$headers = array(
			'Api-Key: ' . $this->credential['api_key'],
			'Content-Type: application/json',
			'Accept: application/json',
		);
		$body = '';
		if (!is_null($data)) {
			$body = json_encode($data);
		}
		if ($this->debug) {
			echo "[Request_param] : " . $body . "\r\n";
		}

		$handle = curl_init();
		curl_setopt($handle, CURLOPT_URL, $url);
		curl_setopt($handle, CURLOPT_HTTPHEADER, $headers);
		curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($handle, CURLOPT_SSL_VERIFYHOST, false);
		curl_setopt($handle, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($handle, CURLOPT_POST, true);
		curl_setopt($handle, CURLOPT_POSTFIELDS, $body);

		$response = curl_exec($handle);
		$code = curl_getinfo($handle, CURLINFO_HTTP_CODE);
		$curl_errno = curl_errno($handle);
		$curl_error = curl_error($handle);
		curl_close($handle);
		if ($curl_errno) {
			throw new \Exception($curl_error, $curl_errno);
		}
		$json_response = json_decode($response);
		if ($code < 200 || $code >= 300 || !is_object($json_response)) {
			throw new \Exception("Request have errors", $code);
		}
		if (!isset($json_response->status) || $json_response->status != 'success') {
			$message = (isset($json_response->message) && $json_response->message !== '')
				? $json_response->message
				: 'SMS cannot be send!';
			throw new \Exception($message, $code);
		}
		if ($this->debug == true) {
			echo "[Responsive_Message] : " . $json_response->message . "\r\n";
			echo "[Responsive_Status] : " . $json_response->status . "\r\n";
		}
		return $json_response;
	}
}
