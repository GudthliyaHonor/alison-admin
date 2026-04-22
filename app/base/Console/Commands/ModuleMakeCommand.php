<?php

namespace App\Console\Commands;

use App\Support\ModuleRegistry;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

class ModuleMakeCommand extends Command
{
    protected $signature = 'module:make {name : 模块名称，建议使用Base或业务名}';

    protected $description = 'Create a new module skeleton';

    public function handle(Filesystem $files): int
    {
        $raw = (string) $this->argument('name');
        $name = Str::studly($raw);
        $basePath = base_path('modules/'.$name);

        if ($files->exists($basePath)) {
            $this->error("模块 {$name} 已存在。");
            return 1;
        }

        $this->makeDirs($files, $basePath);
        $this->makeFiles($files, $name, $basePath);
        ModuleRegistry::scanAndCache();

        $this->info("模块 {$name} 创建成功。");
        $this->line('后续可执行: php artisan route:list');

        return 0;
    }

    protected function makeDirs(Filesystem $files, string $basePath): void
    {
        $dirs = [
            'config',
            'routes',
            'Http/Controllers',
            'Http/Requests',
            'Services',
            'Repositories',
            'DTO',
        ];

        foreach ($dirs as $dir) {
            $files->ensureDirectoryExists($basePath.'/'.$dir);
        }
    }

    protected function makeFiles(Filesystem $files, string $name, string $basePath): void
    {
        $lcName = Str::lower($name);

        $files->put($basePath.'/config/app.php', "<?php\n\nreturn [\n    'name' => '{$lcName}',\n    'enabled' => true,\n];\n");
        $files->put($basePath.'/config/events.php', "<?php\n\nreturn [\n    // EventClass::class => [ListenerClass::class],\n];\n");
        $files->put($basePath.'/ModuleServiceProvider.php', $this->providerTemplate($name));
        $files->put($basePath.'/routes/api.php', "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::middleware('acl:{$lcName}.access')\n    ->get('/{$lcName}/health', function () {\n        return response()->json([\n            'status' => 0,\n            'msg' => 'OK',\n            'success' => true,\n            'data' => ['module' => '{$lcName}'],\n        ]);\n    })\n    ->name('health');\n");
    }

    protected function providerTemplate(string $name): string
    {
        return "<?php\n\nnamespace Modules\\{$name};\n\nuse Illuminate\\Support\\ServiceProvider;\n\nclass ModuleServiceProvider extends ServiceProvider\n{\n    public function register(): void\n    {\n    }\n\n    public function boot(): void\n    {\n    }\n}\n";
    }
}
