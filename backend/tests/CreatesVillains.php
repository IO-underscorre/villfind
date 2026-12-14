<?php

namespace Tests;

use App\Models\Universe;
use App\Models\User;
use App\Models\Villain;
use Illuminate\Support\Str;

/**
 * Creates villains for the feature tests, which tests/Pest.php binds to all
 * of them.
 */
trait CreatesVillains
{
    /**
     * A villain of the "Test Universe", with a unique slug, owned by the given
     * account or by a new one. The id is forced when given.
     */
    protected function createVillain(?User $user = null, string $name = 'Test Villain', ?int $id = null): Villain
    {
        $user ??= User::factory()->create();

        $villain = new Villain([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'universe_id' => Universe::firstOrCreate(['name' => 'Test Universe'])->id,
        ]);
        $villain->user_id = $user->id;
        if ($id) {
            $villain->id = $id;
        }
        $villain->save();

        return $villain;
    }

    /**
     * Two users whose ids differ from their villains' ids, to catch code that
     * mixes user ids and villain ids up.
     *
     * @return array{0: User, 1: Villain, 2: User, 3: Villain}
     */
    protected function createMismatchedVillains(): array
    {
        $first = User::factory()->create();
        $second = User::factory()->create();

        // Each villain takes the id of the other user
        $firstVillain = $this->createVillain($first, 'First Villain', $second->id);
        $secondVillain = $this->createVillain($second, 'Second Villain', $first->id);

        return [$first, $firstVillain, $second, $secondVillain];
    }
}
