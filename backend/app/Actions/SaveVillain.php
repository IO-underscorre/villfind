<?php

namespace App\Actions;

use App\Functions\Helper;
use App\Media\VillainMedia;
use App\Models\Villain;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Creates or updates a villain from the validated fields of a villain form,
 * with its image and CV.
 *
 * Files are stored before the database is touched, so no transaction waits
 * on them. If saving fails the new files are deleted; the files they replace
 * are deleted only once the records are committed, so a failure never leaves
 * the villain pointing at a missing file.
 */
class SaveVillain
{
    public function __construct(private VillainMedia $media) {}

    /**
     * Stores the new files, then saves the villain with its skills and
     * services in one transaction, then deletes the files that were replaced.
     *
     * @param  Villain  $villain  a new villain, with user_id set, or an existing one
     * @param  array<string, mixed>  $data  validated: name, universe_id, phone, country_code,
     *                                      contact_email, skills, services, image, cv
     * @param  array{image?: bool, cv?: bool}  $remove  which media to remove when no new file is sent
     */
    public function handle(Villain $villain, array $data, array $remove = []): Villain
    {
        $stored = [];
        $replaced = [];

        try {
            foreach (['image', 'cv'] as $field) {
                $upload = $data[$field] ?? null;

                if (! $upload instanceof UploadedFile && empty($remove[$field])) {
                    continue;
                }

                if ($villain->{$field}) {
                    $replaced[] = $villain->{$field};
                }

                if ($upload instanceof UploadedFile) {
                    $path = $field === 'image' ? $this->media->storeImage($upload) : $this->media->storeCv($upload);
                    $stored[] = $path;
                } else {
                    $path = null;
                }

                $villain->{$field} = $path;
            }

            DB::transaction(function () use ($villain, $data) {
                // Keep the slug, and the showcase URL, unless the name changes
                if (! $villain->exists || $data['name'] !== $villain->name) {
                    $villain->slug = Helper::generateSlug($data['name'], Villain::class);
                }

                $villain->name = $data['name'];
                $villain->universe_id = $data['universe_id'];
                $villain->phone = ! empty($data['phone']) && ! empty($data['country_code'])
                    ? Helper::formatInternationalPhone($data['country_code'], $data['phone'])
                    : null;
                $villain->contact_email = $data['contact_email'] ?? null;
                $villain->save();

                $villain->skills()->sync($data['skills'] ?? []);
                $villain->services()->sync($data['services'] ?? []);
            });
        } catch (Throwable $exception) {
            array_map($this->media->delete(...), $stored);

            throw $exception;
        }

        array_map($this->media->delete(...), $replaced);

        return $villain;
    }
}
