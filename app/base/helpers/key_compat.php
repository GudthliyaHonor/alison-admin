<?php

if (! function_exists('get_module_class_with_loader_no_ref')) {
    function get_module_class_with_loader_no_ref($className, $container, $prefix = '\\App\\Models\\', $loadAppModule = null)
    {
        return get_module_class_with_loader($className, $container, $prefix, $loadAppModule);
    }
}

if (! function_exists('get_module_class_with_loader')) {
    function get_module_class_with_loader(&$className, $container, $prefix = '\\App\\Models\\', $loadAppModule = null)
    {
        $has = static function ($key) use ($container): bool {
            if ($container instanceof ArrayAccess) {
                return $container->offsetExists($key);
            }
            if (is_array($container)) {
                return array_key_exists($key, $container);
            }
            return false;
        };
        $get = static function ($key, $default = null) use ($container, $has) {
            if (! $has($key)) {
                return $default;
            }
            if ($container instanceof ArrayAccess) {
                return $container[$key];
            }
            if (is_array($container)) {
                return $container[$key];
            }
            return $default;
        };

        $originClassName = $className;
        $className = $prefix.ucfirst($className);
        if (! class_exists($className)) {
            // Compatibility fallback: when called from module controller namespace
            // like Foo\Controllers\Bar, resolve model as Foo\Models\{ModelName}.
            $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 6);
            foreach ($trace as $frame) {
                $callerClass = $frame['class'] ?? null;
                if (! is_string($callerClass) || ! str_contains($callerClass, '\\Controllers\\')) {
                    continue;
                }
                $moduleNamespace = strstr($callerClass, '\\Controllers\\', true);
                if (! is_string($moduleNamespace) || $moduleNamespace === '') {
                    continue;
                }
                $moduleModelClass = $moduleNamespace.'\\Models\\'.ucfirst($originClassName);
                if (class_exists($moduleModelClass)) {
                    $className = $moduleModelClass;
                    return function ($params) use ($className) {
                        return new $className($params);
                    };
                }
            }

            $currentModule = $get('current_module');
            $currModelName = is_object($currentModule) && method_exists($currentModule, 'getName')
                ? $currentModule->getName()
                : null;
            $found = false;
            if ($has('modules')) {
                $modules = $get('modules', []);
                if (! is_iterable($modules)) {
                    $modules = [];
                }
                if ($loadAppModule && $loadAppModule != $currModelName && isset($modules[$loadAppModule])) {
                    $modules[$loadAppModule]->registerClasses($container);
                    if (class_exists($className)) {
                        $found = true;
                    } else {
                        $classLoaderDef = $modules[$loadAppModule]->getClassLoaderDef();
                        if ($classLoaderDef) {
                            foreach ($classLoaderDef as $def) {
                                $newClassName = $def['ns'].'Models\\'.ucfirst($originClassName);
                                if (class_exists($newClassName)) {
                                    $className = $newClassName;
                                    $found = true;
                                    break;
                                }
                            }
                        }
                    }
                } else {
                    foreach ($modules as $module) {
                        if ($module->getName() != $currModelName) {
                            $module->registerClasses($container);
                            if (class_exists($className)) {
                                $found = true;
                                break;
                            }
                        } else {
                            $classLoaderDef = $module->getClassLoaderDef();
                            if ($classLoaderDef) {
                                foreach ($classLoaderDef as $def) {
                                    $newClassName = $def['ns'].'Models\\'.ucfirst($originClassName);
                                    if (class_exists($newClassName)) {
                                        $className = $newClassName;
                                        $found = true;
                                        break 2;
                                    }
                                }
                            }
                        }
                    }
                }
            }
            if (! $found) {
                return false;
            }
        }

        return function ($params) use ($className) {
            return new $className($params);
        };
    }
}

if (! function_exists('ArrayGet')) {
    function ArrayGet($array, $key, $default = null)
    {
        if (!is_array($array) || $key === null || $key === '') {
            return $default;
        }
        if (array_key_exists($key, $array)) {
            return $array[$key];
        }

        $segments = explode('.', (string) $key);
        $value = $array;
        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }
}
