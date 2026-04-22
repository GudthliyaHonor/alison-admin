<?php

namespace App\Models;

use App\Common\Constants;
use App\Common\BaseModel;

class Hello extends BaseModel
{
    public function getGreeting(): string
    {
        return '你好啊啊啊啊啊啊啊啊啊我的天';
    }
}
