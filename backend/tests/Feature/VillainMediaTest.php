<?php

namespace Tests\Feature;

use App\Actions\SaveVillain;
use App\Models\Skill;
use App\Models\Universe;
use App\Models\Villain;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\CreatesVillains;
use Tests\TestCase;

class VillainMediaTest extends TestCase
{
    use CreatesVillains;
    use RefreshDatabase;

    public function test_villains_build_their_media_urls_from_paths_on_the_media_disk(): void
    {
        config(['filesystems.media' => 'public']);
        $villain = $this->createVillain();
        $villain->forceFill(['image' => 'villains/images/joker.webp', 'cv' => null])->save();

        $this->assertSame(Storage::disk('public')->url('villains/images/joker.webp'), $villain->image_url);
        $this->assertNull($villain->cv_url);

        $json = $villain->toArray();
        $this->assertArrayNotHasKey('image', $json);
        $this->assertArrayNotHasKey('cv', $json);
        $this->assertSame($villain->image_url, $json['image_url']);
    }

    public function test_the_public_api_returns_absolute_media_urls(): void
    {
        $villain = $this->createVillain();
        $villain->forceFill(['image' => 'villains/images/joker.webp'])->save();

        $this->getJson("/api/villain/{$villain->slug}")
            ->assertOk()
            ->assertJsonPath('villain.image_url', Storage::disk(config('filesystems.media'))->url('villains/images/joker.webp'))
            ->assertJsonPath('villain.cv_url', null)
            ->assertJsonMissingPath('villain.image');
    }

    public function test_the_migration_turns_stored_urls_into_paths(): void
    {
        $migration = require database_path('migrations/2026_12_13_100000_store_villain_media_as_paths.php');
        $stored = [
            'http://127.0.0.1:8000/storage/uploads/images/joker.webp' => 'uploads/images/joker.webp',
            '/storage/uploads/images/bane.webp' => 'uploads/images/bane.webp',
            'storage/uploads/villain_cvs/Bane_CV.pdf' => 'uploads/villain_cvs/Bane_CV.pdf',
            'https://cdn.example.com/elsewhere.png' => 'https://cdn.example.com/elsewhere.png',
        ];

        foreach (array_keys($stored) as $i => $value) {
            $villain = $this->createVillain(name: "Villain {$i}");
            DB::table('villains')->where('id', $villain->id)->update(['image' => $value, 'cv' => $i ? null : $value]);
        }
        $deleted = $this->createVillain(name: 'Deleted Villain');
        DB::table('villains')->where('id', $deleted->id)->update(['image' => '/storage/uploads/images/gone.webp']);
        $deleted->delete();

        $migration->up();

        $images = DB::table('villains')->orderBy('id')->pluck('image')->all();
        $this->assertSame([...array_values($stored), 'uploads/images/gone.webp'], $images);
        $this->assertSame('uploads/images/joker.webp', DB::table('villains')->orderBy('id')->value('cv'));
    }

    /**
     * The dashboard form with a new image or CV: a multipart POST that
     * overrides the method, as the SPA sends it.
     *
     * @param  array<string, mixed>  $extra
     */
    private function updateVillain(Villain $villain, array $extra): TestResponse
    {
        return $this->actingAs($villain->user)
            ->withHeader('Referer', config('app.frontend_url').'/')
            ->post('/api/dashboard/villain', [
                '_method' => 'PUT',
                'name' => $villain->name,
                'universe_id' => $villain->universe_id,
                'skills' => [Skill::firstOrCreate(['name' => 'Teleportation'])->id],
                ...$extra,
            ], ['Accept' => 'application/json']);
    }

    public function test_uploaded_images_are_stored_as_webp_no_larger_than_the_limit(): void
    {
        $disk = Storage::fake(config('filesystems.media'));
        $villain = $this->createVillain();

        $this->updateVillain($villain, ['image' => UploadedFile::fake()->image('portrait.jpg', 3200, 2000)])
            ->assertOk();

        $path = $villain->fresh()->image;
        $this->assertMatchesRegularExpression('#^villains/images/[0-9a-f-]{36}\.webp$#', $path);
        $disk->assertExists($path);
        [$width, $height, $type] = getimagesizefromstring($disk->get($path));
        $this->assertSame([1600, 1000, IMAGETYPE_WEBP], [$width, $height, $type]);
    }

    public function test_anything_hidden_in_an_uploaded_image_is_dropped(): void
    {
        $disk = Storage::fake(config('filesystems.media'));
        $villain = $this->createVillain();

        // A valid PNG carrying a script after its last chunk
        $file = UploadedFile::fake()->image('trojan.png', 40, 40);
        file_put_contents($file->getRealPath(), '<?php system($_GET["c"]); ?>', FILE_APPEND);

        $this->updateVillain($villain, ['image' => $file])->assertOk();

        $this->assertStringNotContainsString('<?php', $disk->get($villain->fresh()->image));
    }

    public function test_files_that_are_not_images_or_too_large_are_refused(): void
    {
        $disk = Storage::fake(config('filesystems.media'));
        $villain = $this->createVillain();

        $this->updateVillain($villain, ['image' => UploadedFile::fake()->create('notes.jpg', 10, 'text/plain')])
            ->assertJsonValidationErrors('image');
        $this->updateVillain($villain, ['image' => UploadedFile::fake()->image('huge.png', 4001, 10)])
            ->assertJsonValidationErrors('image');
        $this->updateVillain($villain, ['image' => UploadedFile::fake()->create('vector.svg', 1, 'image/svg+xml')])
            ->assertJsonValidationErrors('image');

        $this->assertNull($villain->fresh()->image);
        $this->assertSame([], $disk->allFiles());
    }

    public function test_replaced_and_removed_media_are_deleted(): void
    {
        $disk = Storage::fake(config('filesystems.media'));
        $villain = $this->createVillain();

        $this->updateVillain($villain, [
            'image' => UploadedFile::fake()->image('first.jpg'),
            'cv' => UploadedFile::fake()->create('cv.pdf', 20, 'application/pdf'),
        ]);
        $first = $villain->fresh();
        $this->assertMatchesRegularExpression('#^villains/cvs/[0-9a-f-]{36}\.pdf$#', $first->cv);

        $this->updateVillain($villain, ['image' => UploadedFile::fake()->image('second.jpg')]);
        $second = $villain->fresh();
        $disk->assertMissing($first->image);
        $disk->assertExists($second->image);
        $disk->assertExists($first->cv);

        $this->updateVillain($villain, ['image_delete' => '1', 'cv_delete' => '1']);
        $this->assertNull($villain->fresh()->image);
        $this->assertNull($villain->fresh()->cv);
        $this->assertSame([], $disk->allFiles());
    }

    public function test_a_failed_save_keeps_the_old_image_and_drops_the_new_one(): void
    {
        $disk = Storage::fake(config('filesystems.media'));
        $villain = $this->createVillain();
        $disk->put('villains/images/old.webp', 'old');
        $villain->forceFill(['image' => 'villains/images/old.webp'])->save();

        try {
            app(SaveVillain::class)->handle($villain, [
                'name' => $villain->name,
                'universe_id' => Universe::firstOrCreate(['name' => 'Test Universe'])->id,
                'skills' => [999999], // no such skill: the database refuses it
                'image' => UploadedFile::fake()->image('new.jpg'),
            ]);
            $this->fail('The save should have failed.');
        } catch (QueryException) {
        }

        $this->assertSame('villains/images/old.webp', $villain->fresh()->image);
        $this->assertSame(['villains/images/old.webp'], $disk->allFiles());
    }
}
