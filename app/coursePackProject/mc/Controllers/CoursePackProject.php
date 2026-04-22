<?php
/**
 * 成长地图控制器.
 * User: sw
 * Date: 2023/06/02
 * Time: 17:22
 */

namespace CoursePackProject\Controllers;

use App\Common\Constants;
use App\Common\Controller;
use App\Utils;
use CoursePackProject\Models\CoursePackProject as ModelsCoursePackProject;

class CoursePackProject extends Controller
{

    /**
     * 创建成长地图
     * @param \CoursePackProject\Records\CoursePackProject $record
     * @return int
     */
    public function createAction($type, $record)
    {
        $record = $record->toArray(true);

        /** @var \CoursePackProject\Models\CoursePackProject $model */
        $model = $this->getModel('CoursePackProject');
//
//        if ($record['no']) {
//            $exists = $model->noExists($record['no']);
//            if ($exists) return static::LEARNING_NO_EXIST;
//        }

        $result = $model->createCoursePackProject($type, $record);

        $this->setOutput('result', $result);
        return Constants::SYS_SUCCESS;
    }


}
