<?php

namespace Key\Foundation;

class ModuleHook
{
    protected static $hooks = [];
    protected static $hookKeys = [];

    /**
     * Checks if a hook exists for the given name and module combination.
     *
     * @param string $name The name of the hook to check
     * @param string|null $module The module name (optional)
     * @return bool Returns true if the hook exists, false otherwise
     */
    public static function exists($name, $module = null)
    {
        return isset(static::$hooks[$name . '__' . $module]) && static::$hookKeys[$name . '__' . $module];
    }

    /**
     * Adds a hook callback for a specific module and name combination.
     * 
     * @param string $name The name of the hook
     * @param callable $callback The callback function to execute
     * @param string|null $module The module name (optional)
     * @param bool $runOnce Run only once when the hook is called
     * 
     * @return void Prevents duplicate hooks for same name-module combination
     */
    public static function add($name, $callback, $module = null, $runOnce = true)
    {
        if (isset(static::$hookKeys[$name . '__' . $module])) {
            return;
        }
        static::$hooks[$name][] = [
            'name' => $name,
            'function' => $callback,
            'module' => $module,
            'runOnce' => $runOnce ? 1 : 0,
        ];
        static::$hookKeys[$name . '__' . $module] = 1;
    }

    /**
     * Calls all registered hooks for a given name with specified parameters.
     * 
     * @param string $name The name of the hook to call
     * @param array $params Parameters to pass to the hook functions
     * @return array|false An array of results from each hook call, where each element is an associative array with the hook name as key
     */
    public static function call($name, $params = [])
    {
        $result = [];
        if (isset(static::$hooks[$name])) {
            foreach (static::$hooks[$name] as &$hook) {
                $runOnce = $hook['runOnce'] ?? 1;
                $runTimes = $hook['run_times'] ?? 0;
                if ($runOnce && $runTimes > 0) {
                    // error_log('call - only run once!!!!' . $runTimes);
                    return false;
                }
                // load module classes
                /** @var \Key\Foundation\Module $module */
                $module = require(APPS_PATH . DS . $hook['module'] . DS . 'bootstrap.php');
                $container = $params['app'] ?? null;
                $module->registerClasses($container, true, true, false);
                $result[] = [$name => call_user_func_array($hook['function'], $params)];
                $hook['run_times']++;
            }
        }
        return $result;
    }
}