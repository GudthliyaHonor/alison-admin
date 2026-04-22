<?php
/**
 * 巡检2.0 导出巡检记录exports.
 * User: sw
 * Date: 2024/11/27
 * Time: 15:46
 */

namespace Inspection\Models\Exports;

use App\Models\Employee;
use App\Models\Exports\Basic;
use Inspection\Models\BasicSetting;
use Inspection\Models\InspectionLearnerTask;
use Key\Records\Pagination;

class InspectionLearnerTaskExport extends Basic
{
    const LIMIT = 1000;

    protected $listModel;
    protected $departmentModel;
    protected $employeeModel;

    /** @var \Inspection\Records\InspectionLearnerTaskFilters */
    protected $filter;

    protected $sort;

    protected $fields = [];

    protected function getListModel()
    {
        if (!$this->listModel) {
            $this->listModel = new InspectionLearnerTask($this->app);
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

    /**
     * Set search filter.
     *
     * @param \App\Records\EmployeeListFilter|array $listFilter
     *
     * @return $this
     */
    public function setFilter($filter)
    {
        $this->filter = $filter;
        return $this;
    }

    protected function getConfigureName()
    {
        return 'inspection_learner_task';
    }

    protected function getTotal($sheetKey = 'Sheet1')
    {
        return $this->getListModel()->setFilter($this->filter)->getListCount();
    }

    protected function getPageData($page, $sheetKey = 'Sheet1', $limit = self::LIMIT)
    {
        $pg = new Pagination();
        $pg->setPage($page);
        $pg->setItemsPerPage($limit);

        $model = $this->getListModel();
        return $model->setFilter($this->filter)->setPagination($pg)->setCommentData(true)->getList();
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
        //门店店长
        $row['store_monitor'] = !$row['store_monitor'] ? '' : implode(',', array_column($row['store_monitor'], 'name'));
        if ($row['inspector_type'] == BasicSetting::INSPECTOR_TYPE_ASSIGN) {
            if ($row['eid']) $employee = $this->getEmployeeModel()->getById($row['eid']);
            $row['inspector'] = $row['eid'] ? $row['display'] .'(' . $employee['no'] . ')' : '';
        } elseif ($row['inspector_type'] == BasicSetting::INSPECTOR_TYPE_BATCH) {
            $eids = array_column($row['inspectors'], 'eid');
            if ($eids) $employees = $this->getEmployeeModel()->getByIds($eids);
            $employees = array_column($employees, 'no', 'id');
            foreach ($row['inspectors'] as &$inspector) {
                $inspector['display'] = $inspector['display'] . '(' . $employees[$inspector['eid']] . ')';
            }
            $inspectors = array_column($row['inspectors'], 'display');
            $row['inspector'] = implode(',', $inspectors);
        }

        //carbons
        $row['carbons'] = !$row['carbons'] ? '' : implode(',', array_column($row['carbons'], 'name'));

        //reviewer复核人
        $row['reviewer'] = !$row['reviewer'] ? '' : implode(',', array_column($row['reviewer'], 'name'));

        //巡检状态
        switch ($row['inspection_task_status']) {
            case InspectionLearnerTask::LEARNER_TASK_STATUS_UN_FINISHED:
                $row['inspection_task_status'] = '待巡检';
                break;
            case InspectionLearnerTask::LEARNER_TASK_STATUS_FINISHED:
                $row['inspection_task_status'] = '已完成';
                break;
            case InspectionLearnerTask::LEARNER_TASK_STATUS_SUBMIT:
                $row['inspection_task_status'] = '未提交';
                break;
            default:
                $row['inspection_task_status'] = '--';
                break;
        }

        //巡检结果
        switch ($row['inspection_task_result']) {
            case InspectionLearnerTask::LEARNER_TASK_RESULT_UN_FINISHED:
                $row['inspection_task_result'] = '未通过';
                break;
            case InspectionLearnerTask::LEARNER_TASK_RESULT_FINISHED:
                $row['inspection_task_result'] = '已通过';
                break;
            case InspectionLearnerTask::LEARNER_TASK_RESULT_DEFAULT:
                $row['inspection_task_result'] = '待巡检';
                break;
            default:
                $row['inspection_task_result'] = '--';
                break;
        }
    }
}