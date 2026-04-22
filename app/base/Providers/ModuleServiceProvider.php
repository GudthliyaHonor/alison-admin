<?php

namespace App\Providers;

use App\Support\ModuleRegistry;
use Illuminate\Support\ServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        foreach (ModuleRegistry::all() as $module) {
            $provider = $module['provider'] ?? null;
            if ($provider && class_exists($provider)) {
                app()->register($provider);
            }

            $configPath = $module['config_path'] ?? null;
            if (! $configPath) {
                continue;
            }

            foreach (glob($configPath.'/*.php') ?: [] as $configFile) {
                $moduleConfigName = pathinfo($configFile, PATHINFO_FILENAME);
                $key = sprintf('modules.%s.%s', $module['name'], $moduleConfigName);
                $this->mergeConfigFrom($configFile, $key);
            }
        }
    }
}
