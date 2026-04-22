<?php

namespace Key\Routing\Handlers;

abstract class Base
{

    protected $app;

    public function __construct($app)
    {
        $this->app = $app;
    }
    
    abstract function handle($data, $params = []);
}