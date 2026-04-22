<?php

if (! function_exists('app_module_namespace_to_path')) {
    function app_module_namespace_to_path(string $class): ?string
    {
        $parts = explode('\\', ltrim($class, '\\'));
        if (count($parts) < 2) {
            return null;
        }

        $module = strtolower($parts[0]);
        $relative = implode(DIRECTORY_SEPARATOR, array_slice($parts, 1)).'.php';
        $moduleRoot = base_path('app'.DIRECTORY_SEPARATOR.$module);
        $candidates = [
            $moduleRoot.DIRECTORY_SEPARATOR.'src'.DIRECTORY_SEPARATOR.$relative,
            $moduleRoot.DIRECTORY_SEPARATOR.'mc'.DIRECTORY_SEPARATOR.$relative,
        ];
        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }
}

spl_autoload_register(static function (string $class): void {
    $file = app_module_namespace_to_path($class);
    if ($file !== null) {
        require_once $file;
    }
});
