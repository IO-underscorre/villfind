<?php

namespace Database\Seeders;

use App\Functions\Helper;
use App\Models\Universe;
use App\Models\Villain;
use Illuminate\Database\Seeder;
use Illuminate\Http\File;

/**
 * The villains of villains.csv, each owned by the account of its row (see
 * UsersTableSeeder), with its image copied to the media disk.
 */
class VillainsTableSeeder extends Seeder
{
    /**
     * One villain per row: name, slug, a demo contact address, the image, the
     * phone and the universe.
     */
    public function run(): void
    {
        $csv_file = fopen(__DIR__.'/../data/villains.csv', 'r');

        for ($row_count = 0; ($row_data = fgetcsv($csv_file)) != false; $row_count++) {
            if ($row_count) {
                $new_villain = new Villain;
                $new_villain->name = $row_data[0];
                $new_villain->slug = Helper::generateSlug($row_data[0], Villain::class);
                // Demo public address, different from the private login email
                $new_villain->contact_email = $new_villain->slug.'@villfind.test';
                if ($row_data[1]) {
                    // Copy the seed image (database/data/images) to the media disk
                    $source = __DIR__.'/../data/images/'.$row_data[1];
                    if (is_file($source)) {
                        Villain::mediaDisk()->putFileAs('villains/images', new File($source), $row_data[1]);
                    }
                    $new_villain->image = 'villains/images/'.$row_data[1];
                }
                if ($row_data[2]) {
                    $new_villain->phone = $row_data[2];
                }

                $new_villain->universe_id = Universe::where('name', '=', $row_data[3])->first()->id;
                $new_villain->user_id = $row_count;

                $new_villain->save();
            }
        }
    }
}
