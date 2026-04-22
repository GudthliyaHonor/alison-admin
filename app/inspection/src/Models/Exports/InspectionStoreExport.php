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
use Inspection\Models\InspectionLearnerTask;
use Inspection\Models\InspectionStore;
use Key\Records\Pagination;

class InspectionStoreExport extends Basic
{
    const LIMIT = 1000;

    protected $listModel;

    /** @var \Inspection\Records\InspectionStoreFilters */
    protected $filter;

    protected $fields = [];

    protected function getListModel()
    {
        if (!$this->listModel) {
            $this->listModel = new InspectionStore($this->app);
        }
        return $this->listModel;
    }

    /**
     * Set search filter.
     * @return $this
     */
    public function setFilter($filter)
    {
        $this->filter = $filter;
        return $this;
    }

    protected function getConfigureName()
    {
        return 'inspection_store';
    }

    protected function getTotal($sheetKey = 'Sheet1')
    {
        return $this->getListModel()->setFilter($this->filter)->storeListCount();
    }

    protected function getPageData($page, $sheetKey = 'Sheet1', $limit = self::LIMIT)
    {
        $pg = new Pagination();
        $pg->setPage($page);
        $pg->setItemsPerPage($limit);

        $result = $this->getListModel()->setFilter($this->filter)->setPagination($pg)->storeList();
        $this->getListModel()->handleListWithInspectors($result);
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
        $row['category'] = $row['category']['name'] ?: '';
        $row['area'] = $row['area']['name'] ?: '';

        switch ($row['business_type']) {
            case 1:
                $row['business_type'] = '正常营业';
                break;
            case 2:
                $row['business_type'] = '暂停营业';
                break;
            case 3:
                $row['business_type'] = '永久关闭';
                break;
            default:
                $row['business_type'] = '--';
                break;
        }

        $manager = $row['manager'];
        $names = array_column($manager, 'name');
        $row['manager'] = implode(",", $names);

        $inspectors = $row['inspectors'];
        $row['inspectors'] = '';
        if ($inspectors) {
            $inspectors_displays = array_column($inspectors, 'display');
            $row['inspectors'] = implode(",", $inspectors_displays);

            $inspectors_eids = array_column($inspectors, 'eid');
            $modelEmployee = new Employee($this->app);
            $inspectors_employees = $modelEmployee->getByIds($inspectors_eids, ['id' => 1, 'no' => 1]);
            $inspectors_enos = array_column($inspectors_employees, 'no');
            $row['inspectors_nos'] = implode(",", $inspectors_enos);

        }

        $reviewers = $row['reviewers'];
        $row['reviewers'] = '';
        if ($row['reviewers']) {
            $reviewers = array_column($reviewers, 'name');
            $row['reviewers'] = implode(",", $reviewers);
        }

        $self_check_assistant = $row['self_check_assistant'];
        $row['self_check_assistant'] = '';
        if ($row['self_check_assistant']) {
            $self_check_assistants = array_column($self_check_assistant, 'name');
            $row['self_check_assistant'] = implode(",", $self_check_assistants);
        }
    }
}