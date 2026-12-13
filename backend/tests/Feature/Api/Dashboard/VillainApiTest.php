<?php

namespace Tests\Feature\Api\Dashboard;

use App\Models\Service;
use App\Models\Skill;
use App\Models\Universe;
use App\Models\User;
use App\Models\Villain;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class VillainApiTest extends DashboardTestCase
{
    /**
     * @return array<string, mixed>
     */
    private function form(string $name = 'The Baron', array $extra = []): array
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

    public function test_users_read_their_villain(): void
    {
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
    }

    public function test_users_without_a_villain_create_one(): void
    {
        $disk = Storage::fake(config('filesystems.media'));
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post('/api/dashboard/villain', $this->form(extra: [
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
        $this->assertStringEndsWith('.webp', $villain->image);
    }

    public function test_a_user_cannot_create_a_second_villain(): void
    {
        [$user] = $this->signInWithVillain('First Villain');

        $this->postJson('/api/dashboard/villain', $this->form('Second Villain'))
            ->assertConflict()
            ->assertJsonPath('reason', 'villain-exists');

        $this->assertSame(1, Villain::where('user_id', $user->id)->count());
    }

    public function test_the_form_is_validated(): void
    {
        $this->actingAs(User::factory()->create());

        $this->postJson('/api/dashboard/villain', $this->form('No', ['skills' => [], 'contact_email' => 'nope']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'skills', 'contact_email']);
    }

    public function test_users_update_their_villain_with_a_multipart_form(): void
    {
        $disk = Storage::fake(config('filesystems.media'));
        [, $villain] = $this->signInWithVillain('The Baron');
        $slug = $villain->slug;

        // Files travel only in a POST: the method is overridden
        $this->post('/api/dashboard/villain', $this->form('The Baron', [
            '_method' => 'PUT',
            'contact_email' => 'new-lair@example.com',
            'image' => UploadedFile::fake()->image('baron.png', 300, 300),
        ]), ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.contact_email', 'new-lair@example.com')
            ->assertJsonPath('data.slug', $slug)
            ->assertJsonPath('data.image_url', $disk->url($villain->fresh()->image));

        $this->putJson('/api/dashboard/villain', $this->form('The Baron', ['image_delete' => true]))
            ->assertOk()
            ->assertJsonPath('data.image_url', null);
        $this->assertSame([], $disk->allFiles());
    }

    public function test_users_can_clear_their_public_email(): void
    {
        [, $villain] = $this->signInWithVillain('The Baron');
        $villain->forceFill(['contact_email' => 'lair@example.com'])->save();

        $this->putJson('/api/dashboard/villain', $this->form('The Baron', ['contact_email' => null]))
            ->assertOk()
            ->assertJsonPath('data.contact_email', null);

        $this->assertNull($villain->fresh()->contact_email);
    }

    public function test_users_only_ever_update_their_own_villain(): void
    {
        [$first, $firstVillain, , $secondVillain] = $this->createMismatchedVillains();
        $this->actingAs($first);

        // An id in the request changes nothing: the villain comes from the session
        $this->putJson('/api/dashboard/villain', $this->form('Renamed', ['id' => $secondVillain->id, 'user_id' => $secondVillain->user_id]))
            ->assertOk()
            ->assertJsonPath('data.id', $firstVillain->id);

        $this->assertSame('Renamed', $firstVillain->fresh()->name);
        $this->assertSame('Second Villain', $secondVillain->fresh()->name);
        $this->assertSame($first->id, $firstVillain->fresh()->user_id);
    }

    public function test_users_delete_their_villain(): void
    {
        [$user, $villain] = $this->signInWithVillain();

        $this->deleteJson('/api/dashboard/villain')->assertNoContent();

        $this->assertSoftDeleted($villain);
        $this->assertNull($user->fresh()->villain);

        // A new request loads the user again, without the villain
        $this->actingAs($user->fresh())
            ->getJson('/api/dashboard/villain')
            ->assertNotFound()
            ->assertJsonPath('reason', 'no-villain');
    }

    public function test_the_villain_pages_are_guarded(): void
    {
        $this->assertVillainPagesAreGuarded([
            ['GET', '/api/dashboard/villain'],
            ['PUT', '/api/dashboard/villain'],
            ['DELETE', '/api/dashboard/villain'],
        ]);
    }

    public function test_the_dashboard_answers_in_json_without_the_accept_header(): void
    {
        $this->get('/api/dashboard/villain')->assertUnauthorized()->assertJsonPath('message', 'Unauthenticated.');

        $this->actingAs(User::factory()->unverified()->create())
            ->get('/api/dashboard/villain')
            ->assertForbidden()
            ->assertJsonPath('message', 'Your email address is not verified.');
    }

    public function test_creating_a_villain_needs_a_verified_account(): void
    {
        $this->postJson('/api/dashboard/villain', $this->form())->assertUnauthorized();
        $this->actingAs(User::factory()->unverified()->create())
            ->postJson('/api/dashboard/villain', $this->form())
            ->assertForbidden();
    }
}
