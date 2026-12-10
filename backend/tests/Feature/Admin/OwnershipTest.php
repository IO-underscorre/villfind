<?php

namespace Tests\Feature\Admin;

use App\Models\Message;
use App\Models\Skill;
use App\Models\Universe;
use App\Models\User;
use App\Models\Villain;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreatesVillains;
use Tests\TestCase;

class OwnershipTest extends TestCase
{
    use CreatesVillains;
    use RefreshDatabase;

    public function test_users_cannot_edit_another_users_villain(): void
    {
        [$user, , , $otherVillain] = $this->createMismatchedVillains();

        $this->actingAs($user)
            ->get(route('admin.villains.edit', $otherVillain))
            ->assertRedirect(route('admin.villains.index'));
    }

    public function test_users_cannot_update_another_users_villain(): void
    {
        [$user, , $otherUser, $otherVillain] = $this->createMismatchedVillains();

        $this->actingAs($user)
            ->put(route('admin.villains.update', $otherVillain), $this->villainForm('Stolen Villain'))
            ->assertRedirect(route('admin.villains.index'));

        $otherVillain->refresh();
        $this->assertSame('Second Villain', $otherVillain->name);
        $this->assertSame($otherUser->id, $otherVillain->user_id);
    }

    public function test_users_cannot_delete_another_users_villain(): void
    {
        [$user, , , $otherVillain] = $this->createMismatchedVillains();

        $this->actingAs($user)
            ->delete(route('admin.villains.destroy', $otherVillain))
            ->assertRedirect(route('admin.villains.index'));

        $this->assertModelExists($otherVillain);
    }

    public function test_users_can_update_their_villain_and_keep_its_slug(): void
    {
        [$user, $villain] = $this->createMismatchedVillains();

        $this->actingAs($user)
            ->put(route('admin.villains.update', $villain), $this->villainForm('First Villain'))
            ->assertRedirect(route('admin.villains.index'));

        $this->assertSame($villain->slug, $villain->fresh()->slug);
    }

    public function test_users_can_set_and_clear_their_public_email(): void
    {
        [$user, $villain] = $this->createMismatchedVillains();
        $this->actingAs($user);

        $this->put(route('admin.villains.update', $villain), [...$this->villainForm('First Villain'), 'contact_email' => 'lair@example.com']);
        $this->assertSame('lair@example.com', $villain->fresh()->contact_email);

        $this->put(route('admin.villains.update', $villain), [...$this->villainForm('First Villain'), 'contact_email' => 'not-an-email'])
            ->assertSessionHasErrors('contact_email');

        $this->put(route('admin.villains.update', $villain), $this->villainForm('First Villain'));
        $this->assertNull($villain->fresh()->contact_email);
    }

    public function test_a_user_has_only_one_villain(): void
    {
        [$user] = $this->createMismatchedVillains();

        $this->actingAs($user)->get(route('admin.villains.create'))->assertRedirect(route('admin.villains.index'));
        $this->actingAs($user)->post(route('admin.villains.store'), $this->villainForm('Second Profile'));

        $this->assertSame(1, Villain::where('user_id', $user->id)->count());
    }

    public function test_users_without_a_villain_can_create_one(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.home'))->assertRedirect(route('admin.villains.create'));
        $this->get(route('admin.villains.create'))->assertOk();

        $this->post(route('admin.villains.store'), $this->villainForm('Brand New Villain'))
            ->assertRedirect(route('admin.villains.index'));

        $this->assertSame('Brand New Villain', $user->fresh()->villain->name);
    }

    public function test_users_see_only_their_villains_messages(): void
    {
        [$user, $villain, , $otherVillain] = $this->createMismatchedVillains();
        $this->createMessage($villain, 'Mine Sender');
        $this->createMessage($otherVillain, 'Other Sender');

        $this->actingAs($user)
            ->get(route('admin.messages.index'))
            ->assertOk()
            ->assertSee('Mine Sender')
            ->assertDontSee('Other Sender');
    }

    public function test_users_cannot_read_another_villains_message(): void
    {
        [$user, , , $otherVillain] = $this->createMismatchedVillains();
        $message = $this->createMessage($otherVillain, 'Other Sender');

        $this->actingAs($user)
            ->get(route('admin.messages.show', $message))
            ->assertRedirect(route('admin.messages.index'));
    }

    public function test_users_cannot_delete_another_villains_message(): void
    {
        [$user, $villain, , $otherVillain] = $this->createMismatchedVillains();
        $mine = $this->createMessage($villain, 'Mine Sender');
        $other = $this->createMessage($otherVillain, 'Other Sender');

        $this->actingAs($user)->delete(route('admin.messages.destroy', $other));
        $this->assertModelExists($other);

        $this->actingAs($user)->delete(route('admin.messages.destroy', $mine));
        $this->assertModelMissing($mine);
    }

    public function test_statistics_count_the_users_own_villain(): void
    {
        [$user, $villain, , $otherVillain] = $this->createMismatchedVillains();
        $this->createMessage($villain, 'Mine Sender');
        $this->createMessage($otherVillain, 'Other Sender');
        $this->createMessage($otherVillain, 'Other Sender');

        $response = $this->actingAs($user)->get(route('admin.statistic.index'))->assertOk();

        $this->assertSame([now()->format('Y-m') => 1], $response->viewData('monthlyMessages'));
    }

    public function test_unused_resource_actions_are_not_routed(): void
    {
        [$user] = $this->createMismatchedVillains();
        $this->actingAs($user);

        $this->post('/admin/ratings')->assertMethodNotAllowed();
        $this->delete('/admin/ratings/1')->assertMethodNotAllowed();
        $this->post('/admin/sponsorship')->assertMethodNotAllowed();
        $this->post('/admin/statistic')->assertMethodNotAllowed();
        $this->get('/admin/messages/1/edit')->assertNotFound();
    }

    private function villainForm(string $name): array
    {
        return [
            'name' => $name,
            'universe_id' => Universe::firstOrCreate(['name' => 'Test Universe'])->id,
            'skills' => [Skill::firstOrCreate(['name' => 'Teleportation'])->id],
        ];
    }

    private function createMessage(Villain $villain, string $sender): Message
    {
        return Message::create([
            'villain_id' => $villain->id,
            'full_name' => $sender,
            'email' => 'sender@example.com',
            'content' => 'A message long enough to be valid.',
        ]);
    }
}
