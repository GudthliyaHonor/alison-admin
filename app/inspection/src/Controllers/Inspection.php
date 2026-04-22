<?php

/**
 * 巡检2.0 controller.
 * User: sw
 * Date: 2024/11/27
 * Time: 15:46
 */

namespace Inspection\Controllers;

use App\Common\Constants;
use App\Common\Controller;
use Inspection\Records\InspectionLocationRecord;

class Inspection extends Controller
{

    /**
     * 巡检设置-定位设置保存
     *
     * @param $record InspectionLocationRecord
     * @return int
     * @throws \Key\Exception\DatabaseException
     */
    public function locationAction($record)
    {
        $record = $record->toArray(true);
        /** @var \Inspection\Models\BasicSetting $modelInspection */
        $modelInspection = $this->getModel('BasicSetting', false, '\\Inspection\\Models\\');

        $result = $modelInspection->locationSetting($record);

        $this->setOutput('result', $result);

        if (!$result) {
            return Constants::SYS_ERROR_DEFAULT;
        }

        return Constants::SYS_SUCCESS;
    }
}
