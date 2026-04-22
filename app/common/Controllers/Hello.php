<?php

namespace App\Controllers;

use App\Common\Constants;
use App\Common\Controller;

class Hello extends Controller
{
    public function indexAction(): int
    {
        /** @var \App\Models\Hello $model */
        $model = $this->getModel('Hello');
        $result = $model->getGreeting();

        $this->setOutput('result', $result);

        return Constants::SYS_SUCCESS;
    }
}
