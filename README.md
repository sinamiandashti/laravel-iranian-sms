# Laravel SMS Component


## Installation

1.Installing Via composer
```bash
composer require iamtartan/laravel-iranian-sms
```

2.Add this to your app service providers :
```php
    Tartan\IranianSms\SmsServiceProvider::class,
```

3.Add this to your aliases :
```php
    'IranianSms' => Tartan\IranianSms\Facades\IranianSms::class
```

4.Publish the config file 
```bash
php artisan vendor:publish --tag=config
```


## Usage Example :
```php
    //using the default adapter
    resolve('iranian_sms')->make()->send('0912xxxxxxx','test2x');

    //using kavenegar adapter
    resolve('iranian_sms')->make('kavenegar')->send('0912xxxxxxx','test2x');

    //using farazsms adapter (https://farazsms.com)
    resolve('iranian_sms')->make('farazsms')->send('0912xxxxxxx','test2x');

    //using farazsms pattern / OTP SMS
    resolve('iranian_sms')->make('farazsms')->sendPattern('0912xxxxxxx','pattern-code',['var1' => 'value']);


    //using Facede
    use IranianSms;
    IranianSms::make()->send('0912xxxxxxx','test2x');


```


### available adapters
	* mehrafzar
	* kavenegar
	* farazsms

Faraz SMS REST API documentation: [https://docs.farazsms.com](https://docs.farazsms.com)



## Example config:

```php
<?php

return [
	//Default SMS gateway
	'default' => env('IRANIANSMS_DEFAULT','mehrafzar'), 
	'mehrafzar' => [
		'gateway' => env('IRANIANSMS_MEHRAFZAR_GATEWAY','http://mehrafraz.com/webservice/Service.asmx?WSDL'),
		'username' => env('IRANIANSMS_MEHRAFZAR_USERNAME','test'),
		'password' => env('IRANIANSMS_MEHRAFZAR_PASSWORD','test'),
	],
	'kavenegar' => [
		'gateway' => env('IRANIANSMS_KAVENEGAR_GATEWAY','http://api.kavenegar.com/v1/%s/%s/%s.json/'),
		'api_key' => env('IRANIANSMS_KAVENEGAR_APIKEY','test'),
		'sender' => env('IRANIANSMS_KAVENEGAR_SENDER','test'),
	],
	'farazsms' => [
		'gateway' => env('IRANIANSMS_FARAZSMS_GATEWAY','https://api.farazsms.com'),
		'api_key' => env('IRANIANSMS_FARAZSMS_APIKEY','test'),
		'line_number' => env('IRANIANSMS_FARAZSMS_LINE_NUMBER','test'),
		'number_format' => env('IRANIANSMS_FARAZSMS_NUMBER_FORMAT','english'),
	]
];
```
