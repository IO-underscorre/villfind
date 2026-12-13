<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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
}
