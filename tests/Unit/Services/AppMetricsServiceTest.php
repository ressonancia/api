<?php

use App\Models\App;
use App\Services\AppMetricsService;
use Carbon\Carbon;

pest()->extend(Tests\TestCase::class);

beforeEach(function () {
    $this->service = new AppMetricsService();
});

it('generates signed reverb request url with correct hmac signature and parameters', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 30, 12, 0, 0));

    config([
        'ressonance.reverb_api_url' => 'http://reverb-api:8080',
    ]);

    $app = new App([
        'app_id' => '123456',
        'app_key' => 'my_app_key',
        'app_secret' => 'my_app_secret',
    ]);

    $url = $this->service->signedReverbRequestUrl($app);

    $parsedUrl = parse_url($url);
    expect($parsedUrl['scheme'])->toBe('http');
    expect($parsedUrl['host'])->toBe('reverb-api');
    expect($parsedUrl['port'])->toBe(8080);
    expect($parsedUrl['path'])->toBe('/apps/123456/connections');

    parse_str($parsedUrl['query'], $queryParams);
    expect($queryParams)->toHaveKeys(['auth_key', 'auth_timestamp', 'auth_version', 'auth_signature']);
    expect($queryParams['auth_key'])->toBe('my_app_key');
    expect($queryParams['auth_timestamp'])->toBe((string) time());
    expect($queryParams['auth_version'])->toBe('1.0');

    $paramsToSign = [
        'auth_key' => 'my_app_key',
        'auth_timestamp' => time(),
        'auth_version' => '1.0',
    ];
    ksort($paramsToSign);

    $stringToSign = implode("\n", [
        'GET',
        '/apps/123456/connections',
        http_build_query($paramsToSign),
    ]);

    $expectedSignature = hash_hmac('sha256', $stringToSign, 'my_app_secret');
    expect($queryParams['auth_signature'])->toBe($expectedSignature);
});

it('falls back to host and port when reverb_api_url is not set', function () {
    config([
        'ressonance.reverb_api_url' => null,
        'reverb.servers.reverb.host' => 'reverb.internal',
        'reverb.servers.reverb.port' => 9000,
        'app.force_schema' => false,
    ]);

    $app = new App([
        'app_id' => '999',
        'app_key' => 'key',
        'app_secret' => 'secret',
    ]);

    $url = $this->service->signedReverbRequestUrl($app);

    expect($url)->toStartWith('http://reverb.internal:9000/apps/999/connections?');
});

it('uses https when force_schema is enabled and reverb_api_url is not set', function () {
    config([
        'ressonance.reverb_api_url' => null,
        'reverb.servers.reverb.host' => 'reverb.internal',
        'reverb.servers.reverb.port' => 443,
        'app.force_schema' => true,
    ]);

    $app = new App([
        'app_id' => '999',
        'app_key' => 'key',
        'app_secret' => 'secret',
    ]);

    $url = $this->service->signedReverbRequestUrl($app);

    expect($url)->toStartWith('https://reverb.internal:443/apps/999/connections?');
});
