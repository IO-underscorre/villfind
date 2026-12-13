<?php

namespace Tests\Feature\Api\Dashboard;

use App\Models\User;
use App\Models\Villain;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreatesVillains;
use Tests\TestCase;

/**
 * Requests to the dashboard API, made from the SPA by verified users.
 */
abstract class DashboardTestCase extends TestCase
{
    use CreatesVillains;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Requests come from the SPA, as Sanctum's stateful check expects
        $this->withHeader('Referer', config('app.frontend_url').'/');
    }

    /**
     * A verified user signed in with their villain.
     *
     * @return array{0: User, 1: Villain}
     */
    protected function signInWithVillain(string $name = 'Test Villain'): array
    {
        $user = User::factory()->create();
        $villain = $this->createVillain($user, $name);
        $this->actingAs($user);

        return [$user, $villain];
    }

    /**
     * Checks shared by every page about the villain: guests, unverified
     * accounts and accounts without a villain are turned away. A test calls it
     * once, with all its pages, since each step leaves its user signed in.
     *
     * @param  array<int, array{0: string, 1: string}>  $requests  method and uri
     */
    protected function assertVillainPagesAreGuarded(array $requests): void
    {
        foreach ($requests as [$method, $uri]) {
            $this->json($method, $uri)->assertUnauthorized();
        }

        $this->actingAs(User::factory()->unverified()->create());
        foreach ($requests as [$method, $uri]) {
            $this->json($method, $uri)->assertForbidden();
        }

        $this->actingAs(User::factory()->create());
        foreach ($requests as [$method, $uri]) {
            $this->json($method, $uri)
                ->assertNotFound()
                ->assertJsonPath('reason', 'no-villain');
        }
    }
}
