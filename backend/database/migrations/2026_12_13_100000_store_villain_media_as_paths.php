<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Villains' images and CVs were stored as URLs to the public disk, in more
 * than one form ("http://host/storage/x", "/storage/x", "storage/x"). They
 * become paths on the media disk ("x"), and Villain builds the URLs.
 */
return new class extends Migration
{
    /**
     * Keeps only the path after "storage/".
     */
    public function up(): void
    {
        $this->convert(function (string $value) {
            // An address elsewhere is left as it is: Villain shows it unchanged
            return preg_match('#^(?:https?://[^/]+)?/?storage/(.+)$#', $value, $match) ? $match[1] : $value;
        });
    }

    /**
     * Turns the paths back into full URLs of the public disk.
     */
    public function down(): void
    {
        $this->convert(function (string $value) {
            return preg_match('#^https?://#', $value) ? $value : asset('storage/'.$value);
        });
    }

    /**
     * Applies the conversion to every villain, deleted ones included.
     */
    private function convert(Closure $conversion): void
    {
        DB::table('villains')
            ->where(fn ($query) => $query->whereNotNull('image')->orWhereNotNull('cv'))
            ->orderBy('id')
            ->chunkById(200, function ($villains) use ($conversion) {
                foreach ($villains as $villain) {
                    DB::table('villains')->where('id', $villain->id)->update([
                        'image' => $villain->image === null ? null : $conversion($villain->image),
                        'cv' => $villain->cv === null ? null : $conversion($villain->cv),
                    ]);
                }
            });
    }
};
