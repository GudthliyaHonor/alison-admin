<?php
/**
 * costa成长地图自定义报表导出。
 *
 * @author sw
 * @datetime 2024/07/02 15:03
 */

namespace CoursePackProject\Models\Exports;

use App\Common\Constants;
use App\Models\Employee;
use App\Models\Exports\Basic;
use Key\Records\Pagination;
use Report\Records\CostaStatisticsFilter;
use Report\Models\CostaReport as ModelCostaReport;

class CoursePackProjectLearners extends Basic
{
    const LIMIT = 1000;

    protected $listModel;
    protected $employeeModel;

    protected $filter;
    protected $sort;

    protected $fields = [];

    protected function getListModel()
    {
        if (!$this->listModel) {
            $path = APPS_PATH . DS . 'coursePackProject' . DS . 'mc' . DS . 'Models' . DS . 'CoursePackProject.php';
            require_once($path);
            $this->listModel = new \CoursePackProject\Models\CoursePackProject($this->app);
        }
        return $this->listModel;
    }

    protected function getEmployeeModel()
    {
        if (!$this->employeeModel) {
            $this->employeeModel = new Employee($this->app);
        }
        return $this->employeeModel;
    }

    public function setFilter($filter)
    {
        $this->filter = $filter;
        return $this;
    }

    protected function getConfigureName()
    {
        return 'course_pack_project_statistics_learners';
    }

    protected function getTotal($sheetKey = 'Sheet1')
    {
        return $this->getListModel()->setFilter($this->filter)->reportStatisticsLearnersCount();
    }

    protected function getPageData($page, $sheetKey = 'Sheet1', $limit = self::LIMIT)
    {
        //加入心跳检测
        if ($this->app->offsetExists('mq_connection')) {
            $this->app['mq_connection']->checkHeartBeat();
        }

        $pg = new Pagination();
        $pg->setPage($page);
        $pg->setItemsPerPage($limit);

        $model = $this->getListModel();
        $result = $model->setFilter($this->filter)->setFields([
            'employee_no' => 1,
            'display' => 1,
            'dept_id' => 1,
            'dept' => 1,
            'job' => 1,
            'learning_id' => 1,
            'path_id' => 1,
            'learning_name' => 1,
            'start_time' => 1,
            'end_time' => 1,
            'last_time' => 1,
            'learning_rate' => 1,
            'finished_status' => 1,
            'first_finished_time' => 1,
        ])->reportStatisticsLearnersList($pg);

        return $result;
    }

    protected function writeRows($rows, $writer, $sheetName = 'Sheet1', $sheetKey = 'sheet1')
    {
        foreach ($rows as $row) {
            $this->formatData($row);
            $writer->writeSheetRow($sheetName, $this->formatRow($row, $sheetKey));
        }
    }

    protected function formatData(&$row)
    {
        $row['emp_enabled'] = $row['job']['enabled'] ? '启用' : '禁用';
        $row['department_id'] = $row['dept_id'];
        $positions = $row['job']['positions'] ? array_column($row['job']['positions'], "name") : '';
        $row['position_name'] = $positions ? implode(",", $positions) : '';
        $row['learning_rate'] = round($row['learning_rate'], 2);
        $row['finished_status'] = $row['finished_status'] == 1 ? '未完成' : '已完成';
    }
}