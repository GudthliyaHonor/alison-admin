<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

class ModuleRegistry
{
    public static function all(bool $useCache = true): array
    {
        $cacheFile = (string) config('architecture.modules_cache');

        if ($useCache && File::exists($cacheFile)) {
            $cached = require $cacheFile;
            if (is_array($cached) && self::isValidCache($cached)) {
                return $cached;
            }
        }

        return self::scanAndCache();
    }

    public static function scanAndCache(): array
    {
        $modules = self::scan();
        $cacheFile = (string) config('architecture.modules_cache');

        File::ensureDirectoryExists(dirname($cacheFile));
        File::put(
            $cacheFile,
            '<?php return '.var_export($modules, true).';'
        );

        return $modules;
    }

    public static function scan(): array
    {
        $paths = config('architecture.module_paths');
        $defaultModule = (string) config('architecture.default_module', 'base');
        $fallbackConfigCandidates = [
            base_path('app/common/config'),
            base_path('app/config'),
        ];
        $fallbackConfigPath = null;
        foreach ($fallbackConfigCandidates as $candidate) {
            if (File::isDirectory($candidate)) {
                $fallbackConfigPath = $candidate;
                break;
            }
        }
        $appModulesRoot = base_path('app');
        if (! is_array($paths) || $paths === []) {
            $paths = [(string) config('architecture.modules_path')];
        }
        $modules = [];

        foreach ($paths as $base) {
            $base = (string) $base;
            if (! File::isDirectory($base)) {
                continue;
            }

            foreach (File::directories($base) as $modulePath) {
                $moduleName = basename($modulePath);
                $routeFile = $modulePath.'/routes/api.php';
                $configPath = $modulePath.'/config';
                if (
                    ! File::isDirectory($configPath)
                    && strcasecmp($moduleName, $defaultModule) === 0
                    && is_string($fallbackConfigPath)
                    && File::isDirectory($fallbackConfigPath)
                ) {
                    $configPath = $fallbackConfigPath;
                }

                $eventsFile = $configPath.'/events.php';
                $legacyRoutePath = $configPath.'/routes';
                $providerFile = $modulePath.'/ModuleServiceProvider.php';

                $modules[$moduleName] = [
                    'name' => $moduleName,
                    'path' => $modulePath,
                    'routes' => File::exists($routeFile) ? $routeFile : null,
                    'legacy_routes_path' => File::isDirectory($legacyRoutePath) ? $legacyRoutePath : null,
                    'config_path' => File::isDirectory($configPath) ? $configPath : null,
                    'events' => File::exists($eventsFile) ? $eventsFile : null,
                    'provider' => File::exists($providerFile) ? 'Modules\\'.$moduleName.'\\ModuleServiceProvider' : null,
                ];
            }
        }

        // Also support business modules under app/<module>/config/routes
        if (File::isDirectory($appModulesRoot)) {
            foreach (File::directories($appModulesRoot) as $modulePath) {
                $moduleName = basename($modulePath);
                if (isset($modules[$moduleName])) {
                    continue;
                }

                $configPath = $modulePath.'/config';
                $legacyRoutePath = $configPath.'/routes';
                $eventsFile = $configPath.'/events.php';
                if (! File::isDirectory($legacyRoutePath) && ! File::exists($eventsFile)) {
                    continue;
                }

                $modules[$moduleName] = [
                    'name' => $moduleName,
                    'path' => $modulePath,
                    'routes' => null,
                    'legacy_routes_path' => File::isDirectory($legacyRoutePath) ? $legacyRoutePath : null,
                    'config_path' => File::isDirectory($configPath) ? $configPath : null,
                    'events' => File::exists($eventsFile) ? $eventsFile : null,
                    'provider' => null,
                ];
            }
        }

        if (is_string($fallbackConfigPath) && File::isDirectory($fallbackConfigPath) && ! isset($modules[$defaultModule])) {
            $eventsFile = $fallbackConfigPath.'/events.php';
            $legacyRoutePath = $fallbackConfigPath.'/routes';
            $modules[$defaultModule] = [
                'name' => $defaultModule,
                'path' => str_ends_with(str_replace('\\', '/', $fallbackConfigPath), '/common/config')
                    ? base_path('app/common')
                    : base_path('app'),
                'routes' => null,
                'legacy_routes_path' => File::isDirectory($legacyRoutePath) ? $legacyRoutePath : null,
                'config_path' => $fallbackConfigPath,
                'events' => File::exists($eventsFile) ? $eventsFile : null,
                'provider' => null,
            ];
        }

        ksort($modules);

        return $modules;
    }

    protected static function isValidCache(array $cached): bool
    {
        $projectBase = str_replace('\\', '/', base_path());

        foreach ($cached as $module) {
            if (! is_array($module)) {
                return false;
            }

            foreach (['path', 'legacy_routes_path', 'config_path', 'events'] as $key) {
                $value = $module[$key] ?? null;
                if (! is_string($value) || $value === '') {
                    continue;
                }

                $normalized = str_replace('\\', '/', $value);
                if (! str_starts_with($normalized, $projectBase.'/') && $normalized !== $projectBase) {
                    return false;
                }
            }
        }

        return true;
    }
}
