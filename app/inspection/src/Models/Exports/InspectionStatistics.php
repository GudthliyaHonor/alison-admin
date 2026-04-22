<?php
/**
 * 巡检2.0 exports.
 * User: sw
 * Date: 2024/11/27
 * Time: 15:46
 */

namespace Inspection\Models\Exports;

use App\Models\Employee;
use App\Models\Exports\Basic;
use Inspection\Models\BasicSetting;
use Key\Records\Pagination;

class InspectionStatistics extends Basic
{
    const LIMIT = 1000;

    protected $listModel;
    protected $departmentModel;
    protected $employeeModel;

    /** @var \Inspection\Records\InspectionTableFilters */
    protected $filter;

    protected $sort;

    protected $fields = [];

    protected function getListModel()
    {
        if (!$this->listModel) {
            $this->listModel = new BasicSetting($this->app);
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

    protected function loadConfigure($appName = 'base')
    {
        $name = $this->getConfigureName();

        if (empty($name)) {
            throw new \Exception('Configure name is required!');
        }

        $headers = $this->getListModel()->setFilter($this->filter)->infaithStatisticsHeader(1);

        $newHeaders = [];
        foreach ($headers as $headers_k => $headers_v) {
            $newHeaders[$headers_k] = $headers_v;
            if (preg_match('/^\d+_\d+_\d+$/', $headers_k)) {
                $newKey = $headers_k . '_score';
                $newHeaders[$newKey] = $headers_v;
                unset($newHeaders[$headers_k]);
            }
        }

        $title = [];
        foreach ($newHeaders as $header_key => $header_value) {
            $title[$header_key] = ['title' => $header_value, 'type' => 'string', 'default' => ''];
        }

        $arr = [
            'infaith_course_pack_statistics' => [
                'sheets' => [
                    'Sheet1' => [
                        'columns' => $title
                    ]
                ],
                'output_filename' => '新人成长地图阶段统计'
            ],
        ];
        $this->conf = $arr[$name] ?? false;
        if (!$this->conf) {
            throw new \Exception('No template configure found for ' . $name);
        }
        return $this->conf;
    }

    protected function getConfigureName()
    {
        return 'infaith_course_pack_statistics';
    }

    protected function getTotal($sheetKey = 'Sheet1')
    {
        return $this->getListModel()->setFilter($this->filter)->infaithStatisticsTotal();
    }

    protected function getPageData($page, $sheetKey = 'Sheet1', $limit = self::LIMIT)
    {
        $pg = new Pagination();
        $pg->setPage($page);
        $pg->setItemsPerPage($limit);

        $model = $this->getListModel();
        return $model->setFilter($this->filter)->setPagination($pg)->infaithStatistics();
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
        //部门层级
        $employee = $this->getEmployeeModel()->getByNo($row['no'], ['id' => 1, 'dept_path_desc' => 1]);
        foreach ($employee['dept_path_desc'] as $dept_desc_k => $dept_desc_v) {
            $row['dept_' . $dept_desc_k] = $dept_desc_v;
        }
        $row['assessment_result_avg'] = $row['assessment_result_avg'] ? '进入待观察' : '建议转正';
    }
}