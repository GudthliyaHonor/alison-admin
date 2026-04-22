<?php

namespace App\Support;

use App\Common\ErrorCodes;
use App\Common\Controller as LegacyBaseController;
use Key\Constants as KeyConstants;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class LegacyRouteRegistrar
{
    public static function registerModule(array $module, string $apiPrefix): void
    {
        $routeDir = $module['legacy_routes_path'] ?? (($module['path'] ?? '').'/config/routes');
        if (! is_dir($routeDir)) {
            return;
        }

        foreach (glob($routeDir.'/*.php') ?: [] as $routeFile) {
            $definitions = require $routeFile;
            if (! is_array($definitions)) {
                continue;
            }

            foreach ($definitions as $rule => $config) {
                self::registerOne($module['name'], $apiPrefix, (string) $rule, (array) $config);
            }
        }
    }

    protected static function registerOne(string $moduleName, string $apiPrefix, string $rule, array $config): void
    {
        [$method, $uri] = self::parseRule($rule);
        if ($method === '' || $uri === '') {
            return;
        }

        Route::middleware('api')->prefix($apiPrefix)->match([$method], ltrim($uri, '/'), function (Request $request) use ($moduleName, $config) {
            self::checkAccess($request, $config);
            [$controllerClass, $action] = self::resolveController($moduleName, (string) ($config['controller'] ?? ''));
            $controller = app($controllerClass);
            $params = self::buildParams($moduleName, $request, (array) ($config['inputs'] ?? []));
            $result = call_user_func_array([$controller, $action], $params);

            if ($controller instanceof LegacyBaseController) {
                $successCode = KeyConstants::SYS_SUCCESS;
                return response()->json([
                    'status' => is_int($result) ? $result : $successCode,
                    'msg' => is_int($result) && $result !== $successCode ? 'ERROR' : 'OK',
                    'success' => (is_int($result) ? $result : $successCode) === $successCode,
                    'data' => $controller->getOutputs(),
                ]);
            }

            return $result;
        });
    }

    protected static function parseRule(string $rule): array
    {
        $rule = trim($rule);
        $parts = preg_split('/\s+/', $rule, 2);
        if (! is_array($parts) || count($parts) !== 2) {
            return ['', ''];
        }

        return [strtoupper(trim($parts[0])), trim($parts[1])];
    }

    protected static function resolveController(string $moduleName, string $controllerPath): array
    {
        $controllerPath = trim($controllerPath, '/');
        $parts = explode('/', $controllerPath);
        $actionName = array_pop($parts) ?: 'index';
        $controllerName = array_pop($parts) ?: 'Index';

        $moduleStudly = Str::studly($moduleName);
        $moduleControllerClass = 'Apps\\'.$moduleStudly.'\\Src\\Controllers\\'.ucfirst($controllerName).'Controller';
        $moduleLegacyControllerClass = $moduleStudly.'\\Controllers\\'.ucfirst($controllerName);
        $controllerClass = class_exists($moduleControllerClass)
            ? $moduleControllerClass
            : (class_exists($moduleLegacyControllerClass)
                ? $moduleLegacyControllerClass
                : 'App\\Controllers\\'.ucfirst($controllerName));

        return [$controllerClass, $actionName.'Action'];
    }

    protected static function buildParams(string $moduleName, Request $request, array $inputs): array
    {
        $json = $request->json()->all();
        if (! is_array($json)) {
            $json = [];
        }
        $all = array_merge($request->query(), $request->post(), $json);
        $params = [];

        foreach ($inputs as $name => $setting) {
            $type = strtolower((string) ($setting['type'] ?? 'string'));
            $value = $all[$name] ?? ($setting['default'] ?? null);
            if ($value === null && ! in_array($type, ['int', 'array', 'pagination', 'string'], true)) {
                // Legacy compatibility: allow sending raw JSON fields directly,
                // even when route input name is "record".
                $value = $all;
            }
            $params[] = self::castInput($moduleName, (string) ($setting['type'] ?? $type), $value, (array) $setting, (string) $name);
        }

        return $params;
    }

    protected static function castInput(string $moduleName, string $type, mixed $value, array $setting = [], string $name = ''): mixed
    {
        $typeLower = strtolower($type);
        if ($typeLower === 'int') {
            return (int) $value;
        }
        if ($typeLower === 'array' || $typeLower === 'pagination') {
            return is_array($value) ? $value : [];
        }
        if ($typeLower === 'string') {
            return $value === null ? '' : (string) $value;
        }

        // Support legacy app records and module-scoped records (e.g. Inspection\Records\FooRecord).
        $candidateClasses = [
            $type,
            'App\\Records\\'.$type,
            Str::studly($moduleName).'\\Records\\'.$type,
        ];
        foreach ($candidateClasses as $class) {
            if (is_string($class) && class_exists($class)) {
                if ($name !== '') {
                    $setting['name'] = $name;
                }
                // Force concrete record class to avoid BaseRecord falling back to App\Records\*
                // when resolving non-base "type" aliases.
                $setting['type'] = $class;
                $record = new $class($name !== '' ? $name : $type, is_array($value) ? $value : [], $setting, null, null);
                if (method_exists($record, 'setApp')) {
                    $record->setApp(app());
                }
                // Align with legacy behavior: materialize record defaults immediately
                // so controller `$record->toArray(true)` gets field defaults even when missing input.
                if (method_exists($record, 'getValidValue')) {
                    $validRecord = $record->getValidValue();
                    if ($validRecord !== null) {
                        return $validRecord;
                    }
                }
                return $record;
            }
        }

        return $value;
    }

    protected static function checkAccess(Request $request, array $config): void
    {
        foreach (['acl', 'data_acl'] as $field) {
            $callable = $config[$field] ?? null;
            if (! is_string($callable) || ! str_contains($callable, '::')) {
                continue;
            }
            if (! is_callable($callable)) {
                continue;
            }
            if (call_user_func($callable, $request) === false) {
                throw new AccessDeniedHttpException('No permission');
            }
        }
    }
}
