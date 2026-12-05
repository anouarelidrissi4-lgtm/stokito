<?php

namespace App\Console\Commands;

use App\Support\CompanyRemoval;
use Illuminate\Console\Command;

/** Puts back a company deleted by the superadmin, from its backup file (2026-12-05). */
class CompanyRestore extends Command
{
    protected $signature = 'company:restore {file : storage/app/private/deleted-companies/….json.gz}';

    protected $description = 'Restore a deleted company from its backup file';

    public function handle(): int
    {
        try {
            $id = CompanyRemoval::restore($this->argument('file'));
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info('Société '.$id.' restaurée.');

        return self::SUCCESS;
    }
}
