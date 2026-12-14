<?php

use App\Actions\SaveVillain;
use App\Models\Skill;
use App\Models\Universe;
use App\Models\Villain;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

/*
 * The villains' images and CVs: paths on the media disk, URLs built by the
 * model, the re-encoding of uploaded images, and the clean-up of replaced
 * files.
 */

test('villains build their media urls from paths on the media disk', function () {
    config(['filesystems.media' => 'public']);
    $villain = $this->createVillain();
    $villain->forceFill(['image' => 'villains/images/joker.webp', 'cv' => null])->save();

    expect($villain->image_url)->toBe(Storage::disk('public')->url('villains/images/joker.webp'));
    expect($villain->cv_url)->toBeNull();

    $json = $villain->toArray();
    $this->assertArrayNotHasKey('image', $json);
    $this->assertArrayNotHasKey('cv', $json);
    expect($json['image_url'])->toBe($villain->image_url);
});

test('the public api returns absolute media urls', function () {
    $villain = $this->createVillain();
    $villain->forceFill(['image' => 'villains/images/joker.webp'])->save();

    $this->getJson("/api/villain/{$villain->slug}")
        ->assertOk()
        ->assertJsonPath('villain.image_url', Storage::disk(config('filesystems.media'))->url('villains/images/joker.webp'))
        ->assertJsonPath('villain.cv_url', null)
        ->assertJsonMissingPath('villain.image');
});

test('the migration turns stored urls into paths', function () {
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
    expect($images)->toBe([...array_values($stored), 'uploads/images/gone.webp']);
    expect(DB::table('villains')->orderBy('id')->value('cv'))->toBe('uploads/images/joker.webp');
});

/**
 * The dashboard form with a new image or CV: a multipart POST that
 * overrides the method, as the SPA sends it.
 *
 * @param  array<string, mixed>  $extra
 */
function updateVillain(Villain $villain, array $extra): TestResponse
{
    return test()->actingAs($villain->user)
        ->withHeader('Referer', config('app.frontend_url').'/')
        ->post('/api/dashboard/villain', [
            '_method' => 'PUT',
            'name' => $villain->name,
            'universe_id' => $villain->universe_id,
            'skills' => [Skill::firstOrCreate(['name' => 'Teleportation'])->id],
            ...$extra,
        ], ['Accept' => 'application/json']);
}

test('uploaded images are stored as webp no larger than the limit', function () {
    $disk = Storage::fake(config('filesystems.media'));
    $villain = $this->createVillain();

    updateVillain($villain, ['image' => UploadedFile::fake()->image('portrait.jpg', 3200, 2000)])
        ->assertOk();

    $path = $villain->fresh()->image;
    expect($path)->toMatch('#^villains/images/[0-9a-f-]{36}\.webp$#');
    $disk->assertExists($path);
    [$width, $height, $type] = getimagesizefromstring($disk->get($path));
    expect([$width, $height, $type])->toBe([1600, 1000, IMAGETYPE_WEBP]);
});

test('anything hidden in an uploaded image is dropped', function () {
    $disk = Storage::fake(config('filesystems.media'));
    $villain = $this->createVillain();

    // A valid PNG carrying a script after its last chunk
    $file = UploadedFile::fake()->image('trojan.png', 40, 40);
    file_put_contents($file->getRealPath(), '<?php system($_GET["c"]); ?>', FILE_APPEND);

    updateVillain($villain, ['image' => $file])->assertOk();

    expect($disk->get($villain->fresh()->image))->not->toContain('<?php');
});

test('files that are not images or too large are refused', function () {
    $disk = Storage::fake(config('filesystems.media'));
    $villain = $this->createVillain();

    updateVillain($villain, ['image' => UploadedFile::fake()->create('notes.jpg', 10, 'text/plain')])
        ->assertJsonValidationErrors('image');
    updateVillain($villain, ['image' => UploadedFile::fake()->image('huge.png', 4001, 10)])
        ->assertJsonValidationErrors('image');
    updateVillain($villain, ['image' => UploadedFile::fake()->create('vector.svg', 1, 'image/svg+xml')])
        ->assertJsonValidationErrors('image');

    expect($villain->fresh()->image)->toBeNull();
    expect($disk->allFiles())->toBe([]);
});

test('replaced and removed media are deleted', function () {
    $disk = Storage::fake(config('filesystems.media'));
    $villain = $this->createVillain();

    updateVillain($villain, [
        'image' => UploadedFile::fake()->image('first.jpg'),
        'cv' => UploadedFile::fake()->create('cv.pdf', 20, 'application/pdf'),
    ]);
    $first = $villain->fresh();
    expect($first->cv)->toMatch('#^villains/cvs/[0-9a-f-]{36}\.pdf$#');

    updateVillain($villain, ['image' => UploadedFile::fake()->image('second.jpg')]);
    $second = $villain->fresh();
    $disk->assertMissing($first->image);
    $disk->assertExists($second->image);
    $disk->assertExists($first->cv);

    updateVillain($villain, ['image_delete' => '1', 'cv_delete' => '1']);
    expect($villain->fresh()->image)->toBeNull();
    expect($villain->fresh()->cv)->toBeNull();
    expect($disk->allFiles())->toBe([]);
});

test('a failed save keeps the old image and drops the new one', function () {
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

    expect($villain->fresh()->image)->toBe('villains/images/old.webp');
    expect($disk->allFiles())->toBe(['villains/images/old.webp']);
});
