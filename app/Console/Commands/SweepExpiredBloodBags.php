<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\BloodBag;
use App\Enums\BloodBagStatus;

class SweepExpiredBloodBags extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'blood-bags:sweep-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sweep blood bags and mark expired ones';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $count = BloodBag::where('expiry_date', '<', now())
            ->where('status', '!=', BloodBagStatus::Expired)
            ->update(['status' => BloodBagStatus::Expired]);

        $this->info("Swept and marked {$count} blood bags as expired.");
    }
}
