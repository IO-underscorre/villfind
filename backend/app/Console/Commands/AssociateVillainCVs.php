<?php

namespace App\Console\Commands;

use App\Models\Villain;
use Illuminate\Console\Command;

/**
 * Links CV files already on the media disk to their villains, by name: the CV
 * of "Bane" is uploads/villain_cvs/Bane_CV.pdf. A tool of the original
 * project, for CVs copied onto the disk by hand; the dashboard stores new CVs
 * on its own. A villain without such a file keeps its CV.
 */
class AssociateVillainCVs extends Command
{
    /**
     * @var string
     */
    protected $signature = 'villains:associate-cvs';

    /**
     * @var string
     */
    protected $description = 'Associate the existing CV PDFs with their respective villains in the database';

    /**
     * Checks every villain on the showcase and reports, for each one, whether
     * a CV was found.
     *
     * @return int
     */
    public function handle()
    {
        $cvFolder = 'uploads/villain_cvs/';

        $villains = Villain::all();

        foreach ($villains as $villain) {
            $cvFileName = $villain->name.'_CV.pdf';
            $cvFilePath = $cvFolder.$cvFileName;

            if (Villain::mediaDisk()->exists($cvFilePath)) {
                $villain->cv = $cvFilePath;
                $villain->save();

                $this->info('CV associated for villain: '.$villain->name);
            } else {
                $this->warn('No CV found for villain: '.$villain->name);
            }
        }

        return 0;
    }
}
