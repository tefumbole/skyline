<?php

namespace App\Console\Commands;

use App\Support\CustomerDuplicates;
use Illuminate\Console\Command;

class MergeDuplicateCustomers extends Command
{
    protected $signature = 'customers:merge-duplicates';

    protected $description = 'Keep one customer for each name and remove the duplicate records';

    public function handle()
    {
        $result = CustomerDuplicates::merge();
        $this->info($result['groups'].' names merged. '.$result['removed'].' duplicate customers removed.');

        return 0;
    }
}
