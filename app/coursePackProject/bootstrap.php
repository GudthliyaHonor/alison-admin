<?php
/**
 * App bootstrap.
 */
$module = new \Key\Foundation\Module();
$module->setName('coursePackProject')
    ->setPriority(1024)
    ->addClassLoaderDef('CoursePackProject\\', dirname(__FILE__) . DS . 'mc')
    ->addDependency('base')
    ->setConfigureFile(dirname(__FILE__) . DS . 'config' . DS . 'app.php')
    ->setRoutePath(dirname(__FILE__) . DS . 'config' . DS . 'routes');

return $module;