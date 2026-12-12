<?php

namespace Tests\Feature;

use App\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * The settings that switch between the two deployments (docs/DEPLOYMENT.md).
 */
class DeploymentConfigTest extends TestCase
{
    /** @var array<string, string> */
    private array $env = [];

    protected function tearDown(): void
    {
        foreach (array_keys($this->env) as $name) {
            unset($_SERVER[$name], $_ENV[$name]);
        }

        parent::tearDown();
    }

    /**
     * Load config/cors.php again with the given environment.
     *
     * @param  array<string, string>  $env
     */
    private function corsWith(array $env): void
    {
        foreach ($env as $name => $value) {
            $this->env[$name] = $value;
            $_SERVER[$name] = $_ENV[$name] = $value;
        }

        config(['cors' => require config_path('cors.php')]);
    }

    private function preflightFrom(string $origin)
    {
        return $this->call('OPTIONS', '/api/user', [], [], [], [
            'HTTP_ORIGIN' => $origin,
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ]);
    }

    public function test_by_default_the_public_api_is_open_without_credentials(): void
    {
        $this->corsWith(['CORS_SUPPORTS_CREDENTIALS' => 'false']);

        $response = $this->preflightFrom('https://anyone.example');

        $response->assertHeader('Access-Control-Allow-Origin', '*');
        $response->assertHeaderMissing('Access-Control-Allow-Credentials');
    }

    public function test_with_credentials_only_the_spa_origin_is_allowed(): void
    {
        $this->corsWith([
            'CORS_SUPPORTS_CREDENTIALS' => 'true',
            'FRONTEND_URL' => 'https://villfind.example/',
        ]);

        $this->preflightFrom('https://villfind.example')
            ->assertHeader('Access-Control-Allow-Origin', 'https://villfind.example')
            ->assertHeader('Access-Control-Allow-Credentials', 'true');

        // Another origin is never echoed back: the only allowed origin is sent,
        // which does not match, so the browser refuses the response
        $this->preflightFrom('https://evil.example')
            ->assertHeader('Access-Control-Allow-Origin', 'https://villfind.example');
    }

    public function test_the_visitor_ip_is_read_from_a_trusted_proxy_only(): void
    {
        $ipBehind = function (string $proxy): string {
            $request = Request::create('/', 'GET', server: [
                'REMOTE_ADDR' => $proxy,
                'HTTP_X_FORWARDED_FOR' => '203.0.113.5',
            ]);

            return (new TrustProxies)->handle($request, fn (Request $request) => response($request->ip()))->getContent();
        };

        config(['app.trusted_proxies' => null]);
        $this->assertSame('10.0.0.1', $ipBehind('10.0.0.1'));

        config(['app.trusted_proxies' => '10.0.0.1, 10.0.0.2']);
        $this->assertSame('203.0.113.5', $ipBehind('10.0.0.1'));
        $this->assertSame('10.0.0.9', $ipBehind('10.0.0.9'));
    }
}
