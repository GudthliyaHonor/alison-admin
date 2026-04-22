<?php

namespace App\Console\Commands;

use App\Support\ModuleRegistry;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

class ModuleSyncCommand extends Command
{
    protected $signature = 'module:sync {--fix : 自动补齐缺失目录和文件}';

    protected $description = 'Validate module structure and optionally fix missing skeleton files';

    public function handle(Filesystem $files): int
    {
        $modules = ModuleRegistry::all(false);
        if ($modules === []) {
            $this->warn('未发现任何模块。');
            return 0;
        }

        $hasError = false;
        foreach ($modules as $module) {
            [$missingDirs, $missingFiles] = $this->checkModule($files, $module['path']);
            if ($missingDirs === [] && $missingFiles === []) {
                $this->info("[OK] {$module['name']}");
                continue;
            }

            $hasError = true;
            $this->warn("[MISSING] {$module['name']}");
            foreach ($missingDirs as $dir) {
                $this->line("  dir: {$dir}");
            }
            foreach ($missingFiles as $file) {
                $this->line("  file: {$file}");
            }

            if ($this->option('fix')) {
                $this->fixModule($files, $module['name'], $module['path'], $missingDirs, $missingFiles);
                $this->info("  已补齐 {$module['name']}");
            }
        }

        ModuleRegistry::scanAndCache();

        if ($hasError && ! $this->option('fix')) {
            $this->line('可执行 `php artisan module:sync --fix` 自动补齐。');
            return 1;
        }

        return 0;
    }

    protected function checkModule(Filesystem $files, string $basePath): array
    {
        $requiredDirs = [
            'config', 'routes', 'Http/Controllers', 'Http/Requests', 'Services', 'Repositories', 'DTO',
        ];
        $requiredFiles = [
            'config/app.php', 'config/events.php', 'routes/api.php', 'ModuleServiceProvider.php',
        ];

        $missingDirs = [];
        foreach ($requiredDirs as $dir) {
            if (! $files->isDirectory($basePath.'/'.$dir)) {
                $missingDirs[] = $dir;
            }
        }

        $missingFiles = [];
        foreach ($requiredFiles as $file) {
            if (! $files->exists($basePath.'/'.$file)) {
                $missingFiles[] = $file;
            }
        }

        return [$missingDirs, $missingFiles];
    }

    protected function fixModule(Filesystem $files, string $name, string $basePath, array $missingDirs, array $missingFiles): void
    {
        foreach ($missingDirs as $dir) {
            $files->ensureDirectoryExists($basePath.'/'.$dir);
        }

        $lcName = strtolower($name);
        foreach ($missingFiles as $file) {
            $target = $basePath.'/'.$file;
            if ($file === 'config/app.php') {
                $files->put($target, "<?php\n\nreturn [\n    'name' => '{$lcName}',\n    'enabled' => true,\n];\n");
            } elseif ($file === 'config/events.php') {
                $files->put($target, "<?php\n\nreturn [\n    // EventClass::class => [ListenerClass::class],\n];\n");
            } elseif ($file === 'routes/api.php') {
                $files->put($target, "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::middleware('acl:{$lcName}.access')\n    ->get('/{$lcName}/health', function () {\n        return response()->json([\n            'status' => 0,\n            'msg' => 'OK',\n            'success' => true,\n            'data' => ['module' => '{$lcName}'],\n        ]);\n    })\n    ->name('health');\n");
            } elseif ($file === 'ModuleServiceProvider.php') {
                $files->put($target, $this->providerTemplate($name));
            }
        }
    }

    protected function providerTemplate(string $name): string
    {
        return "<?php\n\nnamespace Modules\\{$name};\n\nuse Illuminate\\Support\\ServiceProvider;\n\nclass ModuleServiceProvider extends ServiceProvider\n{\n    public function register(): void\n    {\n    }\n\n    public function boot(): void\n    {\n    }\n}\n";
    }
}
