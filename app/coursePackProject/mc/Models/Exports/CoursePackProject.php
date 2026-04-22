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

class CoursePackProject extends Basic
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
        return 'course_pack_project_statistics';
    }

    protected function getTotal($sheetKey = 'Sheet1')
    {
        return $this->getListModel()->setDataAcl(true)->setFilter($this->filter)->viewListCount();
    }

    protected function getPageData($page, $sheetKey = 'Sheet1', $limit = self::LIMIT)
    {
        $pg = new Pagination();
        $pg->setPage($page);
        $pg->setItemsPerPage($limit);

        $result = $this->getListModel()->setDataAcl(true)->setFilter($this->filter)->setPagination($pg)->reportStatistics();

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
        $row['pack_nums'] = $row['pack_nums'] ?: 0;
        $row['total_learner'] = $row['total_learner'] ?: 0;
        $row['finished'] = $row['finished'] ?: 0;
        $row['un_finished'] = $row['total_learner'] - $row['finished'];
        $row['avg_rate'] = $row['avg_rate'] ?: 0;
    }
}