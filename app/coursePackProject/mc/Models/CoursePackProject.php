<?php

/**
 * 成长地图
 * User: sw
 * Date: 2023/06/02
 * Time: 11:04
 */

namespace CoursePackProject\Models;

use App\Common\BaseModel;
use App\Common\Constants;
use App\Common\Sequence;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeList;
use App\Models\Learner\Learner;
use App\Models\LearningPack;
use App\Models\Permission;
use App\Models\StudyLine;
use App\Records\StudyLineStage;
use App\Utils;
use CoursePackProject\Records\CoursePackProjectFilters;
use CoursePackProject\Records\StatisticsLearnersFilters;
use Key\Database\Mongodb;
use Key\Records\Pagination;
use MongoDB\BSON\Regex;
use Key\Exception\DatabaseException;
use OpenApi\Models\Liby\Learning;
use App\Common\QueueMessage;
use App\Models\BaseQueue;
use ApprovalWorkflow\Constant;

class CoursePackProject extends BaseModel
{

    protected $empSwitch = false;

    protected $empFields = [];

    protected $redis;

    protected $filter = null;

    /** @var Pagination */
    protected $pg = null;

    protected $sort = null;

    protected $fields = [];

    protected $dataAcl = false;

    /**
     * Set empInfo.
     *
     * @return $this
     */
    public function setEmpSwitch($empSwitch)
    {
        $this->empSwitch = !!$empSwitch;
        return $this;
    }

    public function setEmpFields($empFields)
    {
        $this->empFields = $empFields;
        return $this;
    }

    /**
     * Set filter.
     *
     * @return $this
     */
    public function setFilter($filter)
    {
        $this->filter = $filter;
        return $this;
    }

    /**
     * Set pagination configure.
     *
     * @param Pagination $pg
     *
     * @return $this
     */
    public function setPagination($pg)
    {
        $this->pg = $pg;
        return $this;
    }

    public function setSort($sort)
    {
        $this->sort = $sort;
        return $this;
    }

    public function getSort()
    {
        return $this->sort ?: ['created' => -1];
    }

    public function setFields($fields)
    {
        $this->fields = $fields;
        return $this;
    }

    public function getFields()
    {
        return $this->fields ?: self::DEFAULT_FIELDS;
    }

    public function setDataAcl($dataAcl)
    {
        $this->dataAcl = !!$dataAcl;
        return $this;
    }

    const DEFAULT_FIELDS = [];
    const IS_SHOW_ENABLED = 1;

    public function getRedisId($id, $aid = 0, $key_name = "COURSE_PACK_PROJECT")
    {
        $aid = $aid ?: $this->aid;
        return $key_name . ':' . $aid . '_' . $id;
    }

    public function noExists($no, $fields = [], $ignore_id = 0)
    {
        $cond = [
            'aid' => $this->aid,
            'status' => ['$nin' => [static::DISABLED]],
            'no' => $no
        ];
        if ($ignore_id) $cond['id'] = ['$nin' => [$ignore_id]];
        $result = $this->getMongoMasterConnection()->fetchRow(Constants::COLL_COURSE_PACK_PROJECT, $cond, $fields ?: [
            'created' => 0,
            'updated' => 0,
            'no' => 0
        ]);

        return $result ?: [];
    }

    /**
     * 获取编码.
     *
     * @return boolean|int
     */
    public function getNo()
    {
        $prefix = 'CZ' . date('YmdHi', time());
        $seq_name = 'course_pack_project';
        $no_num = Sequence::getSeparateId($seq_name, $this->aid, 1, 0);
        $len = strlen($no_num);
        if ($len < 3) {
            $zero_num = 2 - $len;
            for ($i = 0; $i < $zero_num; $i++) {
                $prefix = $prefix . '0';
            }
        }
        return $prefix . $no_num;
    }

    /**
     * 可见范围，数据权限
     * @param $cond
     * @return mixed
     * @throws DatabaseException
     */
    public function getPcRange($cond)
    {

        $employee_model = new Employee($this->app);
        $employee = $employee_model->view($this->eid, $this->aid, [
            'groups' => 1,
        ], Employee::ENABLED, 1);
        $groups = ArrayGet($employee, 'groups', []);

        //数据权限
        $permission_model = new Permission($this->app);
        $is_admin = $permission_model->isAdmin($this->eid);
        if (!$is_admin) {
            $is_whole_company = $permission_model->isWholeCompany();
            if (!$is_whole_company) {
                $department_ids = $permission_model->getDepartmentIds();
                $permission_or = ['organization.id' => ['$in' => $department_ids]];
                $cond['$or'][] = $permission_or;
                $cond['$or'][] = ['monitor.id' => $this->eid];
                if ($groups) $cond['$or'][] = ['monitor' => ['$elemMatch' => ['id' => ['$in' => $groups], 'type' => 3]]];
            }
        }

        return $cond;
    }

    /**
     * 可见范围，数据权限
     * @param $cond
     * @return mixed
     * @throws DatabaseException
     */
    public function getH5Range($cond)
    {
        //管理员人群过滤
        $employee_model = new Employee($this->app);
        $employee = $employee_model->view($this->eid, $this->aid, [
            'job_level_id' => 1,
            'department_id' => 1,
            'position_id' => 1,
            'groups' => 1,
        ], Employee::ENABLED, 1);

        $dept_model = new Department($this->app);
        $depts = $dept_model->getMyAndParentDepartment($employee['department_id']);
        $dept_ids = array_column($depts, 'id');
        $position_id = ArrayGet($employee, 'position_id', 0);
        $groups = ArrayGet($employee, 'groups', []);

        $_or = [
            ['show_type' => 1],
            ['show_type' => 2, 'show_range' => ['$elemMatch' => ['id' => ['$in' => $dept_ids], 'type' => 2, 'children_included' => 1]]],
            ['show_type' => 2, 'show_range' => ['$elemMatch' => ['id' => $employee['department_id'], 'type' => 2, 'children_included' => ['$ne' => 1]]]],
            ['show_type' => 2, 'show_range' => ['$elemMatch' => ['id' => ['$in' => $groups], 'type' => 3]]],
            ['show_type' => 2, 'show_range' => ['$elemMatch' => ['id' => $this->eid, 'type' => 4]]],
            ['show_type' => 2, 'show_range' => ['$elemMatch' => ['id' => $position_id, 'type' => 5]]],
            ['show_type' => 2, 'show_range' => [], 'id' => ['$in' => $this->myProjectEmployee($this->eid)]],
        ];

        if ($cond['$or']) {
            $or = array_merge($cond['$or'], $_or);
            $cond['$or'] = $or;
        } else {
            $cond['$or'] = $_or;
        }

        return $cond;
    }

    public function myProjectEmployee($eid = null)
    {
        $cond = [
            'aid' => $this->aid,
            'status' => static::ENABLED,
            'eid' => $eid ?: $this->eid,
        ];

        $result = $this->getMongoMasterConnection()->fetchAll(Constants::COLL_PROJECT_EMPLOYEE, $cond, 0, 0, [], ['project_id' => 1]);

        return $result ? array_values(array_unique(array_column($result, 'project_id'))) : [0];
    }

    /**
     * conditions.
     *
     * @param \CoursePackProject\Records\CoursePackProjectFilters|array $listFilter
     * @return array|bool
     * @throws DatabaseException
     */
    public function getCondition($listFilter)
    {

        if ($listFilter instanceof \CoursePackProject\Records\CoursePackProjectFilters) {
            $listFilter = $listFilter->toArray(true);
        }

        if (!is_array($listFilter)) {
            throw new \InvalidArgumentException('Argument #0 must be an instance of \CoursePackProject\Records\CoursePackProjectFilters or an array');
        }
        $condition = [
            'aid' => $this->aid,
            'status' => static::ENABLED
        ];

        if ($is_show = ArrayGet($listFilter, 'is_show', 0)) {
            $condition['is_show'] = $is_show;
        }
        if ($id = ArrayGet($listFilter, 'id', 0)) {
            $condition['id'] = $id;
        }

        if ($ids = ArrayGet($listFilter, 'ids', [])) {
            $condition['id'] = ['$in' => $ids];
        }

        if ($no = ArrayGet($listFilter, 'no', '')) {
            $condition['no'] = $no;
        }

        if ($nos = ArrayGet($listFilter, 'nos', [])) {
            $condition['no'] = ['$in' => $nos];
        }

        if ($ignoreIds = ArrayGet($listFilter, 'ignoreIds', [])) {
            $condition['id'] = ['$nin' => $ignoreIds];
        }

        if ($certificate_id = ArrayGet($listFilter, 'certificate_id', 0)) {
            $condition['certificate.id'] = $certificate_id;
        }

        if ($certificate_ids = ArrayGet($listFilter, 'certificate_ids', [])) {
            $certificate_ids = $certificate_id ? array_values(array_unique(array_merge([$certificate_id], $certificate_ids))) : $certificate_ids;
            $condition['certificate.id'] = ['$in' => $certificate_ids];
        }

        if ($symbol_id = ArrayGet($listFilter, 'symbol_id', 0)) {
            $condition['symbol.id'] = $symbol_id;
        }

        if ($symbol_ids = ArrayGet($listFilter, 'symbol_ids', [])) {
            $symbol_ids = $symbol_id ? array_values(array_unique(array_merge([$symbol_id], $symbol_ids))) : $symbol_ids;
            $condition['symbol.id'] = ['$in' => $symbol_ids];
        }

        if ($keyword = ArrayGet($listFilter, 'keyword', '')) {
            $condition['$and'][]['$or'] = [
                ['name' => new Regex($keyword, 'im')],
                ['creator.display' => new Regex($keyword, 'im')]
            ];
        }

        return $condition;
    }

    public function getMyProjectId()
    {
        $cond = [
            'aid' => $this->aid,
            'status' => static::ENABLED,
            'eid' => $this->eid,
        ];

        $result = $this->getMongoMasterConnection()->fetchAll(Constants::COLL_PROJECT_EMPLOYEE, $cond, 0, 0, [], ['project_id' => 1]);

        return $result ? array_values(array_unique(array_column($result, 'project_id'))) : [0];
    }

    /**
     * 创建成长地图.
     * @param \CoursePackProject\Records\CoursePackProject $record
     * @return boolean|int
     */
    public function createCoursePackProject($type, $record)
    {
        return $record;
    }

    /**
     * 查看成长地图
     * @param $id
     * @param array $fields .
     * @return array|mixed
     * @throws DatabaseException
     */
    public function view($id, $fields = [])
    {

        $listFilter['id'] = $id;
        $condition = $this->getCondition($listFilter);
        $result = $this->getMongoMasterConnection()->fetchRow(Constants::COLL_COURSE_PACK_PROJECT, $condition);

        $result = Utils::handleFieldsReturn($result, $fields);
        // 先关闭，自动同步还没写
        $result['task_mode'] = ArrayGet($result, 'task_mode', 1);
        $result['applicable_status'] = ArrayGet($result, 'applicable_status', 0);
        $result['applicable_ignore_status'] = ArrayGet($result, 'applicable_ignore_status', 0);
        $result['auto_sync_map_to_node'] = ArrayGet($result, 'auto_sync_map_to_node', 0);
        $result['auto_set_current_node'] = ArrayGet($result, 'auto_set_current_node', 0);
        $result['auto_join_node'] = ArrayGet($result, 'auto_join_node', 0);
        $result['join_pre_num'] = ArrayGet($result, 'join_pre_num', 1);
        $result['join_next_num'] = ArrayGet($result, 'join_next_num', 1);
        $result['auto_sync_node_to_pack'] = ArrayGet($result, 'auto_sync_node_to_pack', 0);
        if ($this->empSwitch) {
            $this->getEmpInfo($result);
        }
        return $result;
    }

    private function getEmpInfo(&$result)
    {
        $monitorEids = array_column($result['monitor'], 'id');
        if ($monitorEids) {
            $modelEmployeeList = new EmployeeList($this->app);
            $employees = $modelEmployeeList->setFields($this->empFields)->onlyFind(['ids' => $monitorEids]);
            $employees = array_column($employees, null, 'id');

            foreach ($result['monitor'] as &$monitor) {
                $monitor['avatar'] = $employees[$monitor['id']]['avatar'] ?: '';
            }
        }
    }

    /**
     * PC成长地图列表
     * @param \CoursePackProject\Records\CoursePackProjectFilters $filters
     * @param $pg
     * @return array
     * @throws DatabaseException
     */
    public function viewList($fields = [])
    {
        $pg = $this->pg;
        if (!$pg) {
            $pg = new Pagination();
            $pg->setPage(0)->setItemsPerPage(0);
        }

        $filters = $this->filter;
        $cond = $this->getCondition($filters);

        //数据权限范围
        if ($this->dataAcl) {
            $cond = $this->getPcRange($cond);
        }

        $result = $this->getMongoMasterConnection()->fetchAll(
            Constants::COLL_COURSE_PACK_PROJECT,
            $cond,
            $pg->getOffset(),
            $pg->getItemsPerPage(),
            $this->getSort(),
            $fields ?: $this->getFields()
        );

        Utils::convertMongoDateToTimestamp($result);

        return $result;
    }

    /**
     * PC成长地图列表数量
     * @throws DatabaseException
     */
    public function viewListCount()
    {
        $filters = $this->filter;
        $cond = $this->getCondition($filters);

        //数据权限范围
        if ($this->dataAcl) {
            $cond = $this->getPcRange($cond);
        }

        return $this->getMongoMasterConnection()->count(Constants::COLL_COURSE_PACK_PROJECT, $cond);
    }

    public function exportStatisticsExportQueue($filter)
    {
        $message = new QueueMessage($this->aid, $this->eid);
        $params = [
            'filter' => $filter
        ];
        $queue = new BaseQueue($this->app);
        $id = $queue->store($queue::QUEUE_EXPORT_COURSE_PACK_PROJECT_STATISTICS, $params);
        $params['q_id'] = $id;
        $message->setPairs($params);

        $queue->queuePublish($queue::QUEUE_EXPORT_COURSE_PACK_PROJECT_STATISTICS, $message);
        return $id;
    }

    public function getAllPackByProjectIds($project_ids)
    {
        $modelStudyLine = new StudyLine($this->app);
        //成长地图的所有节点
        $paths = $modelStudyLine->getListByProjectIds($project_ids, null, ['id' => 1], Constants::STATUS_ENABLED);
        $path_ids = array_column($paths, 'id');
        if (!$path_ids) return [];


        $modelLearningPack = new LearningPack($this->app);
        //        $filters['creator'] = 1;
        //        $filters['monitor'] = 1;
        $filters['publish_status'] = LearningPack::PACK_PUBLISHED;
        if ($path_ids) {
            $filters['path_ids'] = $path_ids;
        }
        $packs = $modelLearningPack->getCoursePackList($filters, Constants::LEARNING_COURSE_PACK, null, [], ['id' => 1]);

        return $packs;
    }

    public function reportStatistics()
    {
        $list = $this->viewList();
        if (!$list) return [];

        foreach ($list as &$value) {
            $packs = $this->getAllPackByProjectIds([$value['id']]);
            if (!$packs) continue;
            $packIds = array_column($packs, 'id');

            //学习包数量
            $value['pack_nums'] = count($packs);

            $statistics = $this->distinctLearners($packIds);
            $value['total_learner'] = $statistics['total_learner']; //参与人数
            $value['finished'] = $statistics['finished']; //完成人数

            //            $value['avg_rate'] = $this->coursePackAvgRate($packIds);

            //完成率 = 完成人数/参与人数
            $value['avg_rate'] = !$statistics['total_learner'] ? 0 : round($statistics['finished'] / $statistics['total_learner'], 2) * 100;
        }

        return $list;
    }

    private function coursePackAvgRate($packIds, $type = Constants::LEARNING_COURSE_PACK)
    {
        $match = [
            'aid' => $this->aid,
            'status' => self::ENABLED,
            'learning_id' => ['$in' => $packIds],
            'type' => $type,
        ];
        $group = [
            '_id' => 0,
            'avg_rate' => ['$avg' => '$learning_rate']
        ];

        $pipeline = [
            ['$match' => $match],
            ['$group' => $group]
        ];

        $result = $this->getMongoMasterConnection()->aggregate(Constants::COLL_LEARNER, $pipeline);
        return $result ? round($result[0]['avg_rate'], 2) : 0;
    }

    private function distinctLearners($packIds, $type = Constants::LEARNING_COURSE_PACK)
    {

        $match = [
            'aid' => $this->aid,
            'status' => self::ENABLED,
            'learning_id' => ['$in' => $packIds],
            'type' => $type,
            'is_examine' => \App\Models\Learner::EXAMINE_REVIEW_PASSES,
            'job.enabled' => self::ENABLED,
            'learning_status' => ['$in' => [\App\Models\Learner::LEARNING_STATUS_PUBLISHED, \App\Models\Learner::LEARNING_STATUS_END]]
        ];

        $project = [
            'learning_id' => 1,
            'type' => 1,
            'eid' => 1,
            'learning_rate' => 1,
            'finished' => ['$cond' => [['$gte' => ['$learning_rate', 100]], 1, 0]],
        ];

        $group = [
            '_id' => '$eid',
            'total_learner' => ['$sum' => 1],
            'finished' => ['$sum' => '$finished'],
            'avg_rate' => ['$avg' => '$learning_rate'],
        ];

        $project_2 = [
            '_id' => 0,
            'eid' => '$_id',
            'total_learner' => 1,
            'finished' => ['$cond' => [['$gte' => ['$avg_rate', 100]], 1, 0]],
        ];

        $group_2 = [
            '_id' => 0,
            'total_learner' => ['$sum' => 1],
            'finished' => ['$sum' => '$finished']
        ];

        $pipeline = [
            ['$match' => $match],
            ['$project' => $project],
            ['$group' => $group],
            ['$project' => $project_2],
            ['$group' => $group_2],
        ];

        $result = $this->getMongoMasterConnection()->aggregate(Constants::COLL_LEARNER, $pipeline);
        return $result ? $result[0] : [];
    }

    public function exportStatisticsLearnersExportQueue($filters)
    {
        $message = new QueueMessage($this->aid, $this->eid);
        $params = [
            'filter' => $filters
        ];
        $queue = new BaseQueue($this->app);
        $id = $queue->store($queue::QUEUE_EXPORT_COURSE_PACK_PROJECT_STATISTICS_LEARNERS, $params);
        $params['q_id'] = $id;
        $message->setPairs($params);

        $queue->queuePublish($queue::QUEUE_EXPORT_COURSE_PACK_PROJECT_STATISTICS_LEARNERS, $message);
        return $id;
    }

    public function exportStatisticsLearnersDetailExportQueue($filter)
    {
        $message = new QueueMessage($this->aid, $this->eid);
        $params = [
            'filter' => $filter
        ];
        $queue = new BaseQueue($this->app);
        $id = $queue->store($queue::QUEUE_EXPORT_COURSE_PACK_PROJECT_STATISTICS_LEARNERS_DETAILS, $params);
        $params['q_id'] = $id;
        $message->setPairs($params);

        $queue->queuePublish($queue::QUEUE_EXPORT_COURSE_PACK_PROJECT_STATISTICS_LEARNERS_DETAILS, $message);
        return $id;
    }

    /**
     * @param $id
     * @param $file_sort
     * @throws DatabaseException
     */
    public function editSort($id, $file_sort)
    {

        $listFilter = [
            'id' => $id
        ];
        $condition = $this->getCondition($listFilter);

        $result = $this->getMongoMasterConnection()->update(Constants::COLL_COURSE_PACK_PROJECT, $condition, [
            '$set' => [
                'sort' => $file_sort
            ]
        ]);

        return $result ?: false;
    }

    /**
     * H5成长地图列表
     * @param \CoursePackProject\Records\CoursePackProjectFilters $filters
     * @param $pg
     * @return array
     * @throws DatabaseException
     */
    public function viewListH5($filters, $pg = null)
    {

        if (!$pg) {
            $pg = new Pagination();
            $pg->setPage(0)->setItemsPerPage(0);
        }
        //基础信息条件查询
        $cond = $this->getCondition($filters);

        //数据权限范围
        if ($this->dataAcl) {
            $project_id = $this->getMyProjectId();
            $cond['id'] = ['$in' => $project_id];
            // $cond = $this->getH5Range($cond);
        }

        $result = $this->getMongoMasterConnection()->fetchAll(
            Constants::COLL_COURSE_PACK_PROJECT,
            $cond,
            $pg->getOffset(),
            $pg->getItemsPerPage(),
            $this->getSort(),
            $this->getFields()
        );

        return $result;
    }

    /**
     * H5成长地图列表数量
     * @param \CoursePackProject\Records\CoursePackProjectFilters $filters
     * @return int
     * @throws DatabaseException
     */
    public function viewListH5Count($filters)
    {
        //基础信息条件查询
        $cond = $this->getCondition($filters);

        //数据权限范围
        if ($this->dataAcl) {
            $project_id = $this->getMyProjectId();
            $cond['id'] = ['$in' => $project_id];
            // $cond = $this->getH5Range($cond);
        }

        $total = $this->getMongoMasterConnection()->count(Constants::COLL_COURSE_PACK_PROJECT, $cond);

        return $total;
    }

    /**
     * 编辑成长地图
     * @param $id
     * @param $record
     * @param $history
     * @return bool
     * @throws DatabaseException
     */
    public function edit($id, $record, $history)
    {
        if (!is_array($record)) $record = $record->toArray();
        // 先关闭，自动同步还没写
        // $record['auto_sync_map_to_node'] = 0;
        // $record['auto_sync_node_to_pack'] = 0;
        $listFilter['id'] = $id;
        $condition = $this->getCondition($listFilter);

        $result = $this->getMongoMasterConnection()->update(Constants::COLL_COURSE_PACK_PROJECT, $condition, [
            '$set' => array_merge($record, [
                'last_eid' => $this->eid,
                'updated' => Mongodb::getMongoDate()
            ])
        ]);

        if ($result) {
            $cache_key = $this->getRedisId($id);
            $this->getCacheInstance()->delete($cache_key);

            //操作日志
            $module = 'course_pack_project';
            $this->setNewData($record)
                ->setOldData($history)
                ->setOp(self::OP_UPDATE)
                ->describe($id, $history['name'], '基本信息')
                ->setOpModule($module)
                ->saveOpLog();
        }

        return $result ?: false;
    }

    /**
     * 删除成长地图
     * @param $id
     * @return bool|int
     * @throws DatabaseException
     */
    public function delete($id)
    {

        $history = $this->view($id);
        $listFilter['id'] = $id;
        $condition = $this->getCondition($listFilter);
        $result = $this->getMongoMasterConnection()->update(Constants::COLL_COURSE_PACK_PROJECT, $condition, [
            '$set' => [
                'last_eid' => $this->eid,
                'status' => self::DISABLED,
                'updated' => Mongodb::getMongoDate()
            ]
        ]);

        if ($result) {
            $cache_key = $this->getRedisId($id);
            $this->getCacheInstance()->delete($cache_key);
            //操作日志
            $module = 'course_pack_project';
            $this->setNewData([])
                ->setOldData($history)
                ->setOp(self::OP_DELETE)
                ->describe($id, $history['name'], '删除')
                ->setOpModule($module)
                ->saveOpLog();

            //根据成长地图ID 删除对应学习包
            $modelLearningPack = new LearningPack($this->app);
            $packs = $modelLearningPack->getPacksFromProjectId($id, Constants::LEARNING_COURSE_PACK);
            foreach ($packs as $pack) {
                $modelLearningPack->remove($pack['id'], $pack['type']);
            }
        }
        return $result;
    }

    public function learnerPermission($learning_id, $type = Constants::COURSE_PACK_PROJECT, $eid = 0)
    {

        $eid = $eid ?: $this->eid;
        $listFilter['id'] = $learning_id;
        $condition = $this->getCondition($listFilter);

        $employee_model = new Employee($this->app);
        $employee = $employee_model->view($this->eid, $this->aid, [
            'department_id' => 1,
            'position_id' => 1,
            'job_level_id' => 1,
            'groups' => 1
        ]);
        //获取当前员工所属部门及其以上部门
        $dept_model = new Department($this->app);
        $depts = $dept_model->getMyAndParentDepartment($eid);
        $dept_ids = array_column($depts, 'id');

        $_cond = [
            ['show_type' => 1],
            ['show_type' => 2, 'show_range' => [
                '$elemMatch' => [
                    '$or' => [
                        ['type' => 4, 'id' => $this->eid],
                        ['type' => 5, 'id' => ArrayGet($employee, 'position_id', 0)],
                        ['type' => 2, 'id' => ArrayGet($employee, 'department_id', 0)],
                        ['type' => 2, 'id' => ['$in' => $dept_ids], 'children_included' => 1],
                        ['type' => 3, 'id' => ['$in' => ArrayGet($employee, 'groups', [])]],
                    ]
                ]
            ]],
        ];

        $condition['$or'] = $_cond;

        $result = $this->getMongoMasterConnection()->count(Constants::COLL_COURSE_PACK_PROJECT, $condition);
        return $result ?: 0;
    }

    private function stalkerCondition($listFilter)
    {
        $eid = $this->eid;
        $cond = $this->getCondition($listFilter);
        $cond['$or'] = [
            ['stalker' => ['$elemMatch' => ['id' => $eid, 'type' => 0]]], //指定人员
        ];

        //当前人所属人群
        $employee_model = new Employee($this->app);
        $employee = $employee_model->view($eid, $this->aid, ['groups' => 1], Employee::ENABLED, 1);
        $groups = ArrayGet($employee, 'groups', []);
        if ($groups) $cond['$or'][] = ['stalker' => ['$elemMatch' => ['id' => ['$in' => $groups], 'type' => 3]]];

        return $cond;
    }

    public function stalkerList($listFilter)
    {
        $pg = $this->pg;
        $cond = $this->stalkerCondition($listFilter);
        $result = $this->getMongoMasterConnection()->fetchAll(
            Constants::COLL_COURSE_PACK_PROJECT,
            $cond,
            $pg ? $pg->getOffset() : 0,
            $pg ? $pg->getItemsPerPage() : 0,
            $this->getSort(),
            $this->getFields()
        );
        Utils::convertMongoDateToTimestamp($result);
        return $result;
    }

    public function stalkerListCount($listFilter)
    {
        $cond = $this->stalkerCondition($listFilter);
        $total = $this->getMongoMasterConnection()->count(Constants::COLL_COURSE_PACK_PROJECT, $cond);
        return $total ?: 0;
    }

    /**
     * 跟踪详情
     * @param $listFilter CoursePackProjectFilters
     * @param $type
     * @return array
     */
    public function stalkerDetail()
    {
        $pipeline = $this->stalkerDetailCond($this->filter, Constants::LEARNING_COURSE_PACK);
        if (!$pipeline) return [];
        $pipeline[] = ['$sort' => ['avg_rate' => -1]];

        $pg = $this->pg;
        if ($pg) {
            $pipeline[] = ['$skip' => $pg->getOffset()];
            $pipeline[] = ['$limit' => $pg->getItemsPerPage()];
        }

        $result = $this->getMongoMasterConnection()->aggregate(Constants::COLL_LEARNER, $pipeline);

        $eids = array_column($result, '_id');

        $modelEmployeeList = new EmployeeList($this->app);
        $employees = $modelEmployeeList->setFields(['id' => 1, 'avatar' => 1, 'display' => 1])->onlyFind(['ids' => $eids]);
        $employees = array_column($employees, null, 'id');
        foreach ($result as $key => $value) {
            $value['display'] = $employees[$value['_id']]['display'];
            $value['avatar'] = $employees[$value['_id']]['avatar'];
            $result[$key] = $value;
        }
        return $result ?: [];
    }

    /**
     * 跟踪详情数据量
     * @return int
     */
    public function stalkerDetailTotal()
    {
        $pipeline = $this->stalkerDetailCond($this->filter, Constants::LEARNING_COURSE_PACK);
        if (!$pipeline) return 0;

        $result = $this->getMongoMasterConnection()->aggregate(Constants::COLL_LEARNER, $pipeline);

        return $result ? count($result) : 0;
    }

    private function stalkerDetailCond($listFilter, $type = Constants::LEARNING_COURSE_PACK)
    {
        //成长地图的节点
        $modelStudyLine = new StudyLine($this->app);
        $paths = $modelStudyLine->getList($listFilter['id'], null, [], Constants::STATUS_ENABLED);
        $path_ids = array_column($paths, 'id');
        if (!$path_ids) return [];

        //获取成长地图下所有的学习包ID
        $packFilter = [
            'path_ids' => $path_ids
        ];
        $modelLearningPack = new LearningPack($this->app);
        $packs = $modelLearningPack->getCoursePackList($packFilter, Constants::LEARNING_COURSE_PACK, null, [], ['id' => 1]);
        $packIds = array_column($packs, 'id');
        if (!$packIds) return [];

        $eids = [];
        $modelEmployeeList = new EmployeeList($this->app);
        //当前人数据权限范围内的人
        $employees = $modelEmployeeList->setFields(['id' => 1])->onlyFind(['enabled' => 1]);
        $eids = array_values(array_unique(array_merge(array_column($employees, 'id'), $eids)));

        if ($listFilter['eid']) {
            $eids = [$listFilter['eid']];
        }

        if ($listFilter['keyword']) {
            $keywordEmployees = $modelEmployeeList->setFields(['id' => 1])
                ->onlyFind([
                    EmployeeList::FILTER_FIELD_KW => $listFilter['keyword']
                ]);
            $eids = array_column($keywordEmployees, 'id');
        }

        //人的学习包平均进度
        $match = [
            'aid' => $this->aid,
            'status' => self::ENABLED,
            'learning_id' => ['$in' => $packIds],
            'type' => $type,
        ];
        if ($eids) $match['eid'] = ['$in' => $eids];

        $dept_ids = ArrayGet($listFilter, 'dept_ids', []);
        $dept_children_included = ArrayGet($listFilter, 'dept_children_included', 0);
        if ($dept_ids) {
            if (!$dept_children_included) {
                $match['dept_id'] = ['$in' => $dept_ids];
            } else {
                $deptModel = new Department($this->app);
                $depts = $deptModel->getAllChildren($dept_ids, ['id' => 1], true);
                $dept_ids = array_column($depts, 'id');
                $match['dept_id'] = ['$in' => $dept_ids];
            }
        }

        $group = [
            '_id' => '$eid',
            'avg_rate' => ['$avg' => '$learning_rate'],
        ];

        $pipeline = [
            ['$match' => $match],
            ['$group' => $group],
        ];

        return $pipeline;
    }

    /**
     * 跟踪-学员统计
     * @param $listFilter CoursePackProjectFilters
     * @return array
     */
    public function stalkerStatistics($listFilter, $type = Constants::LEARNING_COURSE_PACK)
    {
        if (!$listFilter['eid'] || !$listFilter['id']) return [];
        //db.learner.find({aid:1018,eid:16344,path_id:xx,stage_id:xx,status:1,type:20}); //人所有的 学习包
        //成长地图的节点
        $modelStudyLine = new StudyLine($this->app);
        $paths = $modelStudyLine->getList($listFilter['id'], null, ['id' => 1, 'path_name' => 1], Constants::STATUS_ENABLED);
        $path_ids = array_column($paths, 'id');
        if (!$path_ids) return [];

        $stages = $modelStudyLine->getListStage($listFilter['id'], 0, null, Constants::STATUS_ENABLED);
        $stages = array_column($stages, 'stage_name', 'id');

        //获取成长地图下所有的学习包ID
        $packFilter = [
            'path_ids' => $path_ids
        ];
        $modelLearningPack = new LearningPack($this->app);
        $packs = $modelLearningPack->getCoursePackList($packFilter, Constants::LEARNING_COURSE_PACK, null, [], ['id' => 1]);
        if (!$packs) return [];
        $packIds = array_column($packs, 'id');

        $learnerCond = [
            'aid' => $this->aid,
            'status' => self::ENABLED,
            'learning_id' => ['$in' => $packIds],
            'type' => $type,
            'eid' => $listFilter['eid'],
            'path_id' => ['$in' => $path_ids]
        ];
        $result = $this->getMongoMasterConnection()->fetchAll(Constants::COLL_LEARNER, $learnerCond, 0, 0, $this->sort, [
            'learning_id' => 1,
            'learning_name' => 1,
            'learning_rate' => 1,
            'path_id' => 1,
            'stage_id' => 1,
        ]);

        foreach ($paths as $path_key => $path_value) {

            $items = [];
            foreach ($result as $key => $value) {
                if ($value['path_id'] == $path_value['id']) {
                    $item = [
                        'learning_path_id' => $value['learning_id'] . '-' . $value['stage_id'],
                        'learning_path_name' => $value['learning_name'] . '-' . $stages[$value['stage_id']],
                        'learning_rate' => $value['learning_rate'],
                    ];
                    $items[] = $item;
                }
            }

            $path_value['stage_learning'] = $items;
            $paths[$path_key] = $path_value;
        }

        //成长地图基本信息
        $project = $this->view($listFilter['id'], ['id' => 1, 'name' => 1]);

        $learnerDetailList = $this->setFilter(['id' => $listFilter['id'], 'eid' => $listFilter['eid']])->stalkerDetail();
        $info = [
            'project_id' => $project['id'],
            'project_name' => $project['name'],
            'learner_detail' => $learnerDetailList[0] ?: '',
            'paths' => $paths
        ];
        return $info;
    }

    /**
     * @param $filters StatisticsLearnersFilters
     * @return array
     * @throws DatabaseException
     */
    private function reportStatisticsLearnersCondition($filters)
    {
        $filters[\App\Models\Learner::FILTER_FIELD_TYPE] = Constants::LEARNING_COURSE_PACK;

        $allEids = [];

        //部门过滤
        if ($dept_ids = ArrayGet($filters, 'dept_ids', [])) {
            if (ArrayGet($filters, 'dept_children_included', 0)) {
                $department_model = new Department($this->app);
                $depts = $department_model->getAllChildren($dept_ids, ['id' => 1], true);
                if ($depts) $dept_ids = array_column($depts, 'id');
            }
            $filters[\App\Models\Learner::FILTER_FIELD_DEPT_IDS] = $dept_ids;
        }

        //人群
        if ($group_ids = ArrayGet($filters, 'group_ids', [])) {
            $modelEmployeeList = new EmployeeList($this->app);
            $employees = $modelEmployeeList->setFields(['id' => 1])->setWithoutACL(true)->onlyFind([
                EmployeeList::FILTER_FIELD_GRP => $group_ids
            ]);
            if (!$employees) return [];
            unset($filters['group_ids']);

            $allEids = array_merge($allEids, array_column($employees, 'id'));
            $filters[\App\Models\Learner::FILTER_FIELD_EIDS] = $allEids;
        }

        //指定人
        if ($eid = ArrayGet($filters, 'eid', 0)) {
            $allEids = array_merge($allEids, [$eid]);
            $filters[\App\Models\Learner::FILTER_FIELD_EIDS] = $allEids;
        }
        if ($eids = ArrayGet($filters, 'eids', [])) {
            $allEids = array_merge($allEids, $eids);
            $filters[\App\Models\Learner::FILTER_FIELD_EIDS] = $allEids;
        }

        //启用禁用 job_enabled
        $enabled = ArrayGet($filters, 'enabled', -1);
        $filters[\App\Models\Learner::FILTER_FIELD_JOB_ENABLED] = $enabled;

        //指定学习包
        $learning_id = ArrayGet($filters, 'pack_id', 0);
        //指定成长地图
        $project_id = ArrayGet($filters, 'project_id', 0);
        $project_ids = ArrayGet($filters, 'project_ids', []);
        if (!$project_ids && !$project_id && !$learning_id) {
            //数据权限范围内的成长地图
            $list = $this->setDataAcl(false)->viewList(['id' => 1]);
            if (!$list) return [];
            $project_ids = array_column($list, 'id');
            $packs = $this->getAllPackByProjectIds($project_ids);
            if (!$packs) return [];
            $filters[\App\Models\Learner::FILTER_FIELD_LEARNING_IDS] = array_column($packs, 'id');
        } else {
            if ($project_id || $project_ids) {
                if ($project_id) $project_ids = array_merge($project_ids, [$project_id]);
                $packs = $this->getAllPackByProjectIds($project_ids);
                if (!$packs) return [];
                $project_learning_ids = array_column($packs, 'id');
                if ($learning_id) {
                    $allLearningIds = array_intersect([$learning_id], $project_learning_ids);
                    if (!$allLearningIds) return [];
                } else {
                    $allLearningIds = $project_learning_ids;
                }
            } else {
                $allLearningIds = [$learning_id];
            }
            $filters[\App\Models\Learner::FILTER_FIELD_LEARNING_IDS] = $allLearningIds;
        }

        //获取学员
        $modelLearner = new Learner($this->app);
        $condition = $modelLearner->getCondition($filters);

        if ($filters['data_acl']) {
            //数据权限范围内的学员
            $permission_model = new Permission($this->app);
            $is_admin = $permission_model->isAdmin();
            if (!$is_admin) {
                $is_whole_company = $permission_model->isWholeCompany();
                if (!$is_whole_company) {
                    $department_ids = $permission_model->getDepartmentIds();
                    $condition['job.department_id'] = ['$in' => $department_ids];
                }
            }
        }

        $start_time = ArrayGet($filters, 'start_time', '');
        $end_time = ArrayGet($filters, 'end_time', '');
        if ($start_time && $end_time) {
            $condition['start_time'] = ['$gte' => Mongodb::getMongoDate($start_time / 1000), '$lt' => Mongodb::getMongoDate($end_time / 1000)];
        } else if ($start_time) {
            $condition['start_time'] = ['$gte' => Mongodb::getMongoDate($start_time / 1000)];
        } else if ($end_time) {
            $condition['start_time'] = ['$lte' => Mongodb::getMongoDate($end_time / 1000)];
        }

        return $condition;
    }

    public function reportStatisticsLearnersCount()
    {
        $filters = $this->filter;
        $conditon = $this->reportStatisticsLearnersCondition($filters);
        if (!$conditon) return 0;
        return $this->getMongoMasterConnection()->count(Constants::COLL_LEARNER, $conditon);
    }

    public function reportStatisticsLearnersList($pg = null)
    {
        $filters = $this->filter;
        $conditon = $this->reportStatisticsLearnersCondition($filters);
        if (!$conditon) return [];
        $result = $this->getMongoMasterConnection()->fetchAll(Constants::COLL_LEARNER, $conditon, $pg ? $pg->getOffset() : 0, $pg ? $pg->getItemsPerPage() : 10, $this->getSort(), $this->getFields());
        Utils::convertMongoDateToTimestamp($result);

        $path_ids = array_column($result, 'path_id');
        $modelStudyLine = new StudyLine($this->app);
        $path_infos = $modelStudyLine->pathList($path_ids);

        $project_ids = array_values(array_unique(array_column($path_infos, 'project_id'))); //viewList
        $coursePackProjects = $this->setFilter(['ids' => $project_ids])->setFields(['id' => 1, 'name' => 1])->viewList();
        $coursePackProjects = array_column($coursePackProjects, 'name', 'id');

        $path_infos = array_column($path_infos, 'project_id', 'id');

        foreach ($result as &$value) {
            //节点ID
            $path_id = $value['path_id'] ?: 0;

            //查询成长地图ID
            $project_id = $path_infos[$path_id];

            $value['project_id'] = $project_id;
            $value['project_name'] = $coursePackProjects[$project_id];
        }

        return $result;
    }

    public function taskMode($id = null, $task_mode = null, $unlock = null)
    {
        $history = $this->view($id, ['task_mode' => 1, 'unlock' => 1]);

        $db = $this->getMongoMasterConnection();

        $cond = [
            'aid' => $this->aid,
            'status' => 1,
            'id' => $id,
        ];

        $set = [
            'task_mode' => $task_mode,
            'unlock' => $unlock,
            Mongodb::getMongoDate()
        ];

        $result = $db->update(Constants::COLL_COURSE_PACK_PROJECT, $cond, ['$set' => $set]);

        if ($result) {
            $cache_key = $this->getRedisId($id);
            $this->getCacheInstance()->delete($cache_key);

            //操作日志
            $module = 'course_pack_project';
            $this->setNewData($set)
                ->setOldData($history)
                ->setOp(self::OP_UPDATE)
                ->describe($id, $history['name'], '编辑任务模式')
                ->setOpModule($module)
                ->saveOpLog();
        }

        return $result ?: false;
    }

    public function templateEdit($id = null, $template_type = null)
    {
        $history = $this->view($id);

        $db = $this->getMongoMasterConnection();

        $cond = [
            'aid' => $this->aid,
            'status' => 1,
            'id' => $id,
        ];

        $set = [
            'template_type' => $template_type,
            Mongodb::getMongoDate()
        ];

        $result = $db->update(Constants::COLL_COURSE_PACK_PROJECT, $cond, ['$set' => $set]);

        if ($result) {
            $cache_key = $this->getRedisId($id);
            $this->getCacheInstance()->delete($cache_key);

            //操作日志
            $module = 'course_pack_project';
            $this->setNewData($set)
                ->setOldData($history)
                ->setOp(self::OP_UPDATE)
                ->describe($id, $history['name'], '编辑地图模版')
                ->setOpModule($module)
                ->saveOpLog();
        }

        return $result ?: false;
    }

    /**
     * 更新学习包自动加人设置
     */
    public function updateApplicable($id, $record)
    {
        $history = $this->view($id);

        $new_data = [
            'last_eid' => $this->eid,
            'updated' => Mongodb::getMongoDate()
        ];

        $record['applicable_status'] = (int)$record['applicable_status'];

        //学习包的适用条件（人群/岗位）
        if (ArrayGet($record, 'applicable_con') && $record['applicable_con']) {
            foreach ($record['applicable_con'] as $k => $val) {
                $record['applicable_con'][$k]['type'] = (int)$val['type'];
                $record['applicable_con'][$k]['id'] = (int)$val['id'];
            }
        }

        $new_data = array_merge($record, $new_data);

        $result = $this->getMongoMasterConnection()->update(Constants::COLL_COURSE_PACK_PROJECT, [
            'id' => (int)$id,
            'aid' => $this->aid,
            'status' => [
                '$ne' => static::DISABLED
            ]
        ], [
            '$set' => $new_data
        ]);

        if ($result) {
            $cache_key = $this->getRedisId($id);
            $this->getCacheInstance()->delete($cache_key);

            // 异步将岗位/人群下的人加入学习包
            if ($record['applicable_status']) {
                $this->packageQueue($id);
            }

            // 操作日志
            $this->setNewData($new_data)
                ->setOldData($history)
                ->setOp(self::OP_UPDATE)
                ->describe($id, $history['name'], '自动加人设置 - 地图')
                ->setOpModule('course_pack_project')
                ->saveOpLog();
        }

        return $result ?: false;
    }

    /**
     *  异步将岗位/人群下的人加入学习包
     */
    public function packageQueue($project_id)
    {
        $message = new QueueMessage($this->aid, $this->eid);
        $params = [
            'project_id' => $project_id,
        ];
        $queue = new BaseQueue($this->app);
        $id = $queue->store(Constants::QUEUE_PROJECT_EMPLOYEE_AUTO, $params);
        $params['q_id'] = $id;
        $message->setPairs($params);

        $queue->queuePublish(Constants::QUEUE_PROJECT_EMPLOYEE_AUTO, $message);
        return $id;
    }
}
