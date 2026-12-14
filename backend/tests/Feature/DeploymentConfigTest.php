<?php

use App\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Testing\TestResponse;

/*
 * The settings that switch between the two deployments (docs/DEPLOYMENT.md).
 */

/*
 * The settings of the two deployments: CORS with and without credentials,
 * and the visitor's IP behind a trusted proxy.
 */

beforeEach(function () {
    // The variables corsWith() sets, removed after the test
    $this->env = [];
});

afterEach(function () {
    foreach ($this->env as $name) {
        unset($_SERVER[$name], $_ENV[$name]);
    }
});

/**
 * Load config/cors.php again with the given environment.
 *
 * @param  array<string, string>  $env
 */
function corsWith(array $env): void
{
    test()->env = [...test()->env, ...array_keys($env)];
    foreach ($env as $name => $value) {
        $_SERVER[$name] = $_ENV[$name] = $value;
    }

    config(['cors' => require config_path('cors.php')]);
}

function preflightFrom(string $origin): TestResponse
{
    return test()->call('OPTIONS', '/api/user', [], [], [], [
        'HTTP_ORIGIN' => $origin,
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
    ]);
}

test('by default the public api is open without credentials', function () {
    corsWith(['CORS_SUPPORTS_CREDENTIALS' => 'false']);

    $response = preflightFrom('https://anyone.example');

    $response->assertHeader('Access-Control-Allow-Origin', '*');
    $response->assertHeaderMissing('Access-Control-Allow-Credentials');
});

test('with credentials only the spa origin is allowed', function () {
    corsWith([
        'CORS_SUPPORTS_CREDENTIALS' => 'true',
        'FRONTEND_URL' => 'https://villfind.example/',
    ]);

    preflightFrom('https://villfind.example')
        ->assertHeader('Access-Control-Allow-Origin', 'https://villfind.example')
        ->assertHeader('Access-Control-Allow-Credentials', 'true');

    // Another origin is never echoed back: the only allowed origin is sent,
    // which does not match, so the browser refuses the response
    preflightFrom('https://evil.example')
        ->assertHeader('Access-Control-Allow-Origin', 'https://villfind.example');
});

test('the visitor ip is read from a trusted proxy only', function () {
    $ipBehind = function (string $proxy): string {
        $request = Request::create('/', 'GET', server: [
            'REMOTE_ADDR' => $proxy,
            'HTTP_X_FORWARDED_FOR' => '203.0.113.5',
        ]);

        return (new TrustProxies)->handle($request, fn (Request $request) => response($request->ip()))->getContent();
    };

    config(['app.trusted_proxies' => null]);
    expect($ipBehind('10.0.0.1'))->toBe('10.0.0.1');

    config(['app.trusted_proxies' => '10.0.0.1, 10.0.0.2']);
    expect($ipBehind('10.0.0.1'))->toBe('203.0.113.5');
    expect($ipBehind('10.0.0.9'))->toBe('10.0.0.9');
});
