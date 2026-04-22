<?php

namespace App\Console\Commands;

use App\Support\ModuleRegistry;
use Illuminate\Console\Command;

class ModuleCacheCommand extends Command
{
    protected $signature = 'module:cache';

    protected $description = 'Scan modules and rebuild module cache';

    public function handle(): int
    {
        $modules = ModuleRegistry::scanAndCache();

        $this->info(sprintf('Module cache rebuilt. %d module(s) loaded.', count($modules)));

        return 0;
    }
}
