<?php
/**
 * App bootstrap.
 */
$module = new \Key\Foundation\Module();
$module->setName('inspection')
    ->setPriority(1024)
    ->addClassLoaderDef('Inspection\\', dirname(__FILE__) . DS . 'src')
    ->addDependency('base')
    ->setConfigureFile(dirname(__FILE__) . DS . 'config' . DS . 'app.php')
    ->setRoutePath(dirname(__FILE__) . DS . 'config' . DS . 'routes');

return $module;