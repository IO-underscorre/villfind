<?php

namespace App\Media;

use App\Models\Villain;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Exceptions\RuntimeException as ImageException;
use Intervention\Image\ImageManager;

/**
 * Stores the villains' images and CVs on the media disk, under random names.
 *
 * Images are never stored as uploaded: they are decoded and encoded again as
 * WebP, turned upright from their EXIF orientation and scaled down. Encoding
 * again drops the metadata (camera, GPS position) and anything hidden in the
 * file that is not pixels. CVs are PDFs, stored as they are.
 */
class VillainMedia
{
    /** The longest side of a stored image, in pixels. */
    public const IMAGE_MAX_SIDE = 1600;

    /**
     * The largest image accepted, per side: decoding takes about four bytes
     * per pixel, so this keeps a huge image from exhausting the memory.
     */
    public const UPLOAD_MAX_SIDE = 4000;

    /** The WebP quality, from 0 to 100. */
    private const IMAGE_QUALITY = 82;

    /**
     * Stores an image as WebP under villains/images/, publicly readable.
     *
     * @param  string  $field  the form field to report an unreadable image on
     * @return string the path on the media disk
     *
     * @throws ValidationException when the file is not an image GD can read
     */
    public function storeImage(UploadedFile $file, string $field = 'image'): string
    {
        $images = ImageManager::gd(autoOrientation: true, decodeAnimation: false, strip: true);

        try {
            $encoded = $images->read($file->getRealPath())
                ->scaleDown(self::IMAGE_MAX_SIDE, self::IMAGE_MAX_SIDE)
                ->toWebp(quality: self::IMAGE_QUALITY);
        } catch (ImageException) {
            throw ValidationException::withMessages([$field => __('This image could not be read. Try another file.')]);
        }

        $path = 'villains/images/'.Str::uuid().'.webp';
        Villain::mediaDisk()->put($path, (string) $encoded, 'public');

        return $path;
    }

    /**
     * Stores a CV as it is under villains/cvs/, publicly readable. The form
     * request has already checked that it is a PDF.
     *
     * @return string the path on the media disk
     */
    public function storeCv(UploadedFile $file): string
    {
        return Villain::mediaDisk()->putFileAs('villains/cvs', $file, Str::uuid().'.pdf', 'public');
    }

    /**
     * Deletes a file from the media disk. Nothing happens without a path, or
     * for an address outside the disk (see Villain::mediaUrl()), which is not
     * ours to delete.
     */
    public function delete(?string $path): void
    {
        if ($path && ! Str::startsWith($path, ['http://', 'https://'])) {
            Villain::mediaDisk()->delete($path);
        }
    }
}
