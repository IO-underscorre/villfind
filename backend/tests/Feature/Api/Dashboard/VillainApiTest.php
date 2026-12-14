<?php

use App\Models\Service;
use App\Models\Skill;
use App\Models\Universe;
use App\Models\User;
use App\Models\Villain;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
 * The villain's own form in the dashboard: reading, creating, updating with
 * files, and deleting it.
 */

/**
 * The fields of the villain form: a universe, skill and service that exist,
 * a phone and a public address, and any extra fields.
 *
 * @return array<string, mixed>
 */
function villainForm(string $name = 'The Baron', array $extra = []): array
{
    return [
        'name' => $name,
        'universe_id' => Universe::firstOrCreate(['name' => 'Test Universe'])->id,
        'skills' => [Skill::firstOrCreate(['name' => 'Teleportation'])->id],
        'services' => [Service::firstOrCreate(['name' => 'Revenge'])->id],
        'country_code' => '+39',
        'phone' => '333 123 4567',
        'contact_email' => 'lair@example.com',
        ...$extra,
    ];
}

test('users read their villain', function () {
    [, $villain] = $this->signInWithVillain('The Baron');
    $villain->skills()->sync([Skill::firstOrCreate(['name' => 'Teleportation'])->id]);
    $villain->forceFill(['phone' => '+39 3331234567'])->save();

    $this->getJson('/api/dashboard/villain')
        ->assertOk()
        ->assertJsonPath('data.id', $villain->id)
        ->assertJsonPath('data.name', 'The Baron')
        ->assertJsonPath('data.universe.name', 'Test Universe')
        ->assertJsonPath('data.skills.0.name', 'Teleportation')
        ->assertJsonPath('data.phone', ['country_code' => '+39', 'number' => '3331234567'])
        ->assertJsonPath('data.image_url', null)
        ->assertJsonMissingPath('data.user_id')
        ->assertJsonMissingPath('data.image');
});

test('users without a villain create one', function () {
    $disk = Storage::fake(config('filesystems.media'));
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->post('/api/dashboard/villain', villainForm(extra: [
        'image' => UploadedFile::fake()->image('baron.jpg', 800, 1000),
        'cv' => UploadedFile::fake()->create('cv.pdf', 20, 'application/pdf'),
    ]), ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.name', 'The Baron')
        ->assertJsonPath('data.slug', 'the-baron')
        ->assertJsonPath('data.phone.number', '3331234567')
        ->assertJsonPath('data.services.0.name', 'Revenge');

    $villain = $user->fresh()->villain;
    $disk->assertExists([$villain->image, $villain->cv]);
    expect($villain->image)->toEndWith('.webp');
});

test('a user cannot create a second villain', function () {
    [$user] = $this->signInWithVillain('First Villain');

    $this->postJson('/api/dashboard/villain', villainForm('Second Villain'))
        ->assertConflict()
        ->assertJsonPath('reason', 'villain-exists');

    expect(Villain::where('user_id', $user->id)->count())->toBe(1);
});

test('the form is validated', function () {
    $this->actingAs(User::factory()->create());

    $this->postJson('/api/dashboard/villain', villainForm('No', ['skills' => [], 'contact_email' => 'nope']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'skills', 'contact_email']);
});

test('users update their villain with a multipart form', function () {
    $disk = Storage::fake(config('filesystems.media'));
    [, $villain] = $this->signInWithVillain('The Baron');
    $slug = $villain->slug;

    // Files travel only in a POST: the method is overridden
    $this->post('/api/dashboard/villain', villainForm('The Baron', [
        '_method' => 'PUT',
        'contact_email' => 'new-lair@example.com',
        'image' => UploadedFile::fake()->image('baron.png', 300, 300),
    ]), ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('data.contact_email', 'new-lair@example.com')
        ->assertJsonPath('data.slug', $slug)
        ->assertJsonPath('data.image_url', $disk->url($villain->fresh()->image));

    $this->putJson('/api/dashboard/villain', villainForm('The Baron', ['image_delete' => true]))
        ->assertOk()
        ->assertJsonPath('data.image_url', null);
    expect($disk->allFiles())->toBe([]);
});

test('users can clear their public email', function () {
    [, $villain] = $this->signInWithVillain('The Baron');
    $villain->forceFill(['contact_email' => 'lair@example.com'])->save();

    $this->putJson('/api/dashboard/villain', villainForm('The Baron', ['contact_email' => null]))
        ->assertOk()
        ->assertJsonPath('data.contact_email', null);

    expect($villain->fresh()->contact_email)->toBeNull();
});

test('users only ever update their own villain', function () {
    [$first, $firstVillain, , $secondVillain] = $this->createMismatchedVillains();
    $this->actingAs($first);

    // An id in the request changes nothing: the villain comes from the session
    $this->putJson('/api/dashboard/villain', villainForm('Renamed', ['id' => $secondVillain->id, 'user_id' => $secondVillain->user_id]))
        ->assertOk()
        ->assertJsonPath('data.id', $firstVillain->id);

    expect($firstVillain->fresh()->name)->toBe('Renamed');
    expect($secondVillain->fresh()->name)->toBe('Second Villain');
    expect($firstVillain->fresh()->user_id)->toBe($first->id);
});

test('users delete their villain', function () {
    [$user, $villain] = $this->signInWithVillain();

    $this->deleteJson('/api/dashboard/villain')->assertNoContent();

    $this->assertSoftDeleted($villain);
    expect($user->fresh()->villain)->toBeNull();

    // A new request loads the user again, without the villain
    $this->actingAs($user->fresh())
        ->getJson('/api/dashboard/villain')
        ->assertNotFound()
        ->assertJsonPath('reason', 'no-villain');
});

test('the villain pages are guarded', function () {
    $this->assertVillainPagesAreGuarded([
        ['GET', '/api/dashboard/villain'],
        ['PUT', '/api/dashboard/villain'],
        ['DELETE', '/api/dashboard/villain'],
    ]);
});

test('the dashboard answers in json without the accept header', function () {
    $this->get('/api/dashboard/villain')->assertUnauthorized()->assertJsonPath('message', 'Unauthenticated.');

    $this->actingAs(User::factory()->unverified()->create())
        ->get('/api/dashboard/villain')
        ->assertForbidden()
        ->assertJsonPath('message', 'Your email address is not verified.');
});

test('creating a villain needs a verified account', function () {
    $this->postJson('/api/dashboard/villain', villainForm())->assertUnauthorized();
    $this->actingAs(User::factory()->unverified()->create())
        ->postJson('/api/dashboard/villain', villainForm())
        ->assertForbidden();
});
