<?php
/**
 * 巡检2.0 导出巡检得分明细exports.
 * User: sw
 * Date: 2024/11/27
 * Time: 15:46
 */

namespace Inspection\Models\Exports;

use App\Models\Employee;
use App\Models\Exports\Basic;
use Inspection\Models\BasicSetting;
use Inspection\Models\InspectionLearnerTask;
use Inspection\Models\InspectionLearnerTaskItem;
use Key\Records\Pagination;

class InspectionLearnerTaskScoreExport extends Basic
{
    const LIMIT = 1000;

    protected $listModel;
    protected $itemListModel;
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

    protected function getItemListModel()
    {
        if (!$this->itemListModel) {
            $this->itemListModel = new InspectionLearnerTaskItem($this->app);
        }
        return $this->itemListModel;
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
        return 'inspection_learner_task_score';
    }

    /**
     * 执行导出。
     *
     * @return string
     */
    public function export()
    {
        $opts = getopt('', ['debug::', 'debugMode::']);
        if (isset($opts['debug'])) {
            $this->setDebug(true, $opts['debugMode'] ?? 0);
        }

        $this->debug('load configure');
        $this->loadConfigure();

        // $postfix = self::FILE_EXT;
        // $filename = $this->getFilenameDefinition();
        $sheets = $this->getSheetsDefinition();

        $this->debug('before render');
        // prepare 3rd data, for example: employee info
        $this->beforeRender();

        $this->debug('render header');
        $writer = $this->getWriter();
        $writer->setCompany('yidianzhishi');
        $writer->setTempDir(env('EXPORT_XLSX_TEMP_DIR', sys_get_temp_dir()));
        foreach ($sheets as $sheetKey => $sheet) {

            $sheetName = $sheet['name'] ?? $sheetKey;

            $this->writeSheetHeader($writer, $sheetKey, $sheetName);

            // Get total count
            $total = $this->getTotal($sheetKey);
            $pages = ceil($total / static::LIMIT);
            $this->debug($sheetKey . ' Total: ' . $total);
            $this->debug('Limit: ' . static::LIMIT);
            $this->debug('Pages: ' . $pages);
            $this->debug('Memory used: ' . memory_get_usage(true));

            if ($pages) {
                $this->debug('before Page Render');
                // prepare data before page render
                $this->beforePageRender($sheetKey);
                for ($i = 0; $i < $pages; $i++) {
                    $this->writePageDate($writer, $sheetKey, $sheetName, $i);
                }
            }

            $this->debug('after render');
            $this->afterRender($sheetKey);
        }

        // clean the variables
        $rows = null;

        $this->debug('end');
        return $this->end($writer);
    }

    private function baseHeader(){
        $baseHeader = [
            'store_no' => '门店编号',
            'store_name' => '门店',
            'store_monitor' => '店长',
            'inspector' => '巡检员',
            'inspection_time_finished' => '巡检完成时间',
            'score_total' => '总分',
            'score_actual' => '实际得分',
            'inspection_task_result' => '巡检结果',
        ];
        return $baseHeader;
    }

    protected function loadConfigure($appName = 'base')
    {
        $filters = $this->filter;
        $name = $this->getConfigureName();

        if (empty($name)) {
            throw new \Exception('Configure name is required!');
        }

        $baseHeader = $this->baseHeader();
        $title = [];
        foreach ($baseHeader as $baseHeaderKey => $baseHeaderValue) {
            $title[$baseHeaderKey] = ['title' => $baseHeaderValue, 'type' => 'string', 'default' => ''];
            if ($baseHeaderKey == 'inspection_time_finished') {
                $title[$baseHeaderKey] = ['title' => $baseHeaderValue, 'type' => 'datetime', 'render' => 'Datetime'];
            }
        }

        $learnerTasks = $this->getListModel()->setFilter($this->filter)->getList();

        foreach ($learnerTasks as $learnerTask) {
            $groups = $this->getItemListModel()->setFilter(['inspection_id' => $filters['inspection_id'], 'learner_task_id' => $learnerTask['id']])->getGroupList();
            foreach ($groups as $groupKey => $groupValue) {

                $title[$filters['inspection_id'] . '_' .  $groupValue['group_id']] = ['title' => $groupValue['group_name'], 'type' => 'string', 'default' => ''];

                $tasks = $this->getItemListModel()->setFilter([
                    'inspection_id' => $filters['inspection_id'],
                    'learner_task_id' => $learnerTask['id'],
                    'group_id' => $groupValue['group_id']
                ])->setFields([
                    'inspection_id' => 1,
                    'learner_task_id' => 1,
                    'group_id' => 1,
                    'task_id' => 1,
                    'task_name' => 1,
                    'task_score' => 1,
                    'task_score_actual' => 1,
                ])->getList();

                foreach ($tasks as $taskKey => $taskValue) {
                    $title[$filters['inspection_id'] . '_' .  $groupValue['group_id'] . '_' . $taskValue['task_id']] = ['title' => $taskValue['task_name'], 'type' => 'string', 'default' => ''];
                }
            }
        }

        $arr = [
            'inspection_learner_task_score' => [
                'sheets' => [
                    'Sheet1' => [
                        'columns' => $title
                    ]
                ],
                'output_filename' => '巡检得分明细'
            ],
        ];
        $this->conf = $arr[$name] ?? false;
        if (!$this->conf) {
            throw new \Exception('No template configure found for ' . $name);
        }
        return $this->conf;
    }

    protected function getTotal($sheetKey = 'Sheet1')
    {
        return $this->getListModel()->setFilter($this->filter)->getListCount();
    }

    protected function getPageData($page, $sheetKey = 'Sheet1', $limit = self::LIMIT)
    {
        $filters = $this->filter;
        $pg = new Pagination();
        $pg->setPage($page);
        $pg->setItemsPerPage($limit);

        $model = $this->getListModel();
        $learnerTasks = $model->setFilter($filters)->setPagination($pg)->getList();

        foreach ($learnerTasks as &$learnerTask) {

            $groups = $this->getItemListModel()->setFilter(['inspection_id' => $filters['inspection_id'], 'learner_task_id' => $learnerTask['id']])->getGroupList();

            foreach ($groups as $groupKey => $groupValue) {

                $learnerTask[$filters['inspection_id'] . '_' . $groupValue['group_id']] = $groupValue['group_score'];

                $tasks = $this->getItemListModel()->setFilter([
                    'inspection_id' => $filters['inspection_id'],
                    'learner_task_id' => $learnerTask['id'],
                    'group_id' => $groupValue['group_id']
                ])->setFields([
                    'inspection_id' => 1,
                    'learner_task_id' => 1,
                    'group_id' => 1,
                    'task_id' => 1,
                    'task_name' => 1,
                    'task_score' => 1,
                    'task_score_actual' => 1,
                ])->getList();

                foreach ($tasks as $taskKey => $taskValue) {
                    $learnerTask[$filters['inspection_id'] . '_' . $groupValue['group_id'] . '_' . $taskValue['task_id']] = $taskValue['task_score_actual'] > 0 ? $taskValue['task_score_actual'] : 0;
                }
            }
        }

        return $learnerTasks;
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