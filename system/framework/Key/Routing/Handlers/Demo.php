<?php

namespace Key\Routing\Handlers;


class Demo extends Base
{
    public function handle($data)
    {
        error_log('Demo handler called with data: ' . json_encode($data));
        return $data;
    }
}