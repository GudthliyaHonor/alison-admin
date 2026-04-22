<?php
/**
 * 巡检2.0 基类model.
 * User: sw
 * Date: 2024/11/27
 * Time: 15:46
 */

namespace Inspection\Models;

use App\Common\BaseModel;
use App\Common\Constants;
use App\Common\Sequence;
use App\Models\Category\General;
use App\Models\EmployeeList;
use App\Models\Notify;
use Key\Database\Mongodb;
use App\Models\Employee;
use Inspection\Records\InspectionSettingRecord;
use Key\Exception\DatabaseException;
use Key\Records\Pagination;
use App\Utils;


class BasicSetting extends BaseModel
{

    //操作日志
    protected $withoutHandleLog = false;

    public function setWithoutHandleLog($withoutHandleLog)
    {
        $this->withoutHandleLog = !!$withoutHandleLog;
        return $this;
    }

    protected $creator = [];
    protected $inspectorType;

    protected $filter = null;

    /** @var Pagination */
    protected $pg = null;

    protected $sort = null;

    protected $fields = [];

    protected $limit;

    protected $history = [];

    const DEFAULT_FIELDS = [];

    const TYPE_ITEM_JUDGING_RATING = 1; //判断评分 打勾打叉，0或者巡检项对应的分值
    const TYPE_ITEM_DIRECT_RATING = 2; //直接打分  0-巡检项设置的分值之间，小数保留1位
    const TYPE_ITEM_DEDUCT_POINTS = 3; //扣分      0-巡检项设置的分值之间，小数保留1位，但是计算总分的时候是扣这个分值的
    const TYPE_ITEM_MULTILINE = 4; //多行文本      不计分题

    const TYPE_TASK_ORDINARY = 1; //普通项
    const TYPE_TASK_DEADLINE = 2; //红线项
    const TYPE_TASK_REJECT = 3; //否决项

    /**
     * 巡检表提交方式
     */
    const TABLE_SUBMIT_TYPE_ALL = 1; //整体提交
    const TABLE_SUBMIT_TYPE_GROUP = 2; //分类提交

    /**
     * 门店状态
     */
    const BUSINESS_TYPE_NORMAL = 1; //正常营业
    const BUSINESS_TYPE_STOP = 2; //暂停营业
    const BUSINESS_TYPE_CLOSE = 3; //永久关闭

    /**
     * 巡检项目巡检周期
     */
    const INSPECTION_CYCLE_DEFAULT = 0; //否
    const INSPECTION_CYCLE_DAY = 1; //每天
    const INSPECTION_CYCLE_WEEK = 2; //每周
    const INSPECTION_CYCLE_MONTH = 3; //每月

    /**
     * 巡检项目整体状态
     */
    const INSPECTION_STATUS_DRAFT = 1; //草稿
    const INSPECTION_STATUS_UN_START = 2; //未开始
    const INSPECTION_STATUS_ING = 3; //进行中
    const INSPECTION_STATUS_END = 4; //已结束

    /**
     * 巡检项目发布状态
     */
    const INSPECTION_PUBLISH_DRAFT = 1; //草稿
    const INSPECTION_PUBLISHED = 2; //已发布

    /**
     * 巡检项目参与范围
     */
    const INSPECTION_LEARNER_ALL = 1; //全体巡检员
    const INSPECTION_LEARNER_APPOINT = 2; //指定巡检员

    /**
     * 巡检项目门店-巡检员，1-1对1 2-1对多
     */
    const INSPECTOR_TYPE_ASSIGN = 1; //门店-巡检员1对1
    const INSPECTOR_TYPE_BATCH = 2; //门店-巡检员1对多

    /**
     * 处理巡检员的巡检任务信息
     */
    const LEARNER_TASK_SOURCE_FAIL = 0; //来源错误
    const LEARNER_TASK_SOURCE_PUBLISH = 1; //发布巡检
    const LEARNER_TASK_SOURCE_ADD = 2; //添加巡检员
    const LEARNER_TASK_SOURCE_ADD_BATCH = 5; //添加巡检员-门店 1-X
    const LEARNER_TASK_SOURCE_DEL = 3; //删除巡检员
    const LEARNER_TASK_SOURCE_EDIT = 4; //编辑巡检员（门店信息）

    /**
     * 处理巡检员的巡检任务的巡检项信息
     */
    const LEARNER_TASK_ITEMS_SOURCE_FAIL = 0; //来源错误
    const LEARNER_TASK_ITEMS_SOURCE_ADD = 1; //巡讲项目-巡检员任务-巡检项-新增
    const LEARNER_TASK_ITEMS_SOURCE_EDIT = 2; //巡讲项目-巡检员任务-巡检项-编辑
    const LEARNER_TASK_ITEMS_SOURCE_DEL = 3; //巡讲项目-巡检员任务-巡检项-删除

    //巡检类型 1巡检/2自检
    const INSPECTION_TASK_TYPE_DEFAULT = 1;//巡检
    const INSPECTION_TASK_TYPE_SELF = 2; //自检

    /**
     * 巡检员巡检项目完成状态
     */
    const LEARNER_INSPECTION_STATUS_UN_FINISHED = 1; //未完成
    const LEARNER_INSPECTION_STATUS_FINISHED = 2; //已完成

    /**
     * 巡检员巡检任务的巡检状态，已完成则巡检结果有已通过/未通过，待巡检则巡检结果为默认
     */
    const LEARNER_TASK_STATUS_UN_FINISHED = 1; //待巡检
    const LEARNER_TASK_STATUS_FINISHED = 2; //已完成
    const LEARNER_TASK_STATUS_SUBMIT = 3; //未提交（只有巡检项目开启门店现场拍照才有）
    const LEARNER_TASK_STATUS_REVIEW = 4; //待复核（只有巡检项目开启门店复核才有）

    /**
     * 巡检员巡检任务的巡检结果（巡检任务的通过状态）
     */
    const LEARNER_TASK_RESULT_DEFAULT = 0; //默认
    const LEARNER_TASK_RESULT_UN_FINISHED = 1; //未通过
    const LEARNER_TASK_RESULT_FINISHED = 2; //已通过

    /**
     * 巡检员-巡检任务的-巡检项，完成状态
     */
    const ITEM_LEARNER_TASK_STATUS_UN_FINISHED = 0; //未完成
    const ITEM_LEARNER_TASK_STATUS_FINISHED = 1; //已完成

    /**
     * 巡检员-巡检任务的-巡检项，通过状态
     */
    const ITEM_LEARNER_TASK_DEFAULT = 0; //默认
    const ITEM_LEARNER_TASK_PASSED = 1; //通过
    const ITEM_LEARNER_TASK_UN_PASSED = 2; //未通过

    const ITEM_SUBMIT_INSPECTOR = 1;//巡检员
    const ITEM_SUBMIT_REVIEWER = 2;//复核人
    /**
     * 巡检员-巡检任务的-巡检项，提交状态
     */
    const ITEM_SUBMIT_STATUS_FAIL = 0; //未提交
    const ITEM_SUBMIT_STATUS_TRUE = 1; //巡检员已提交
    const ITEM_SUBMIT_STATUS_REVIEW_TRUE = 2; //复核人已提交

    /**
     * 巡检项适用
     */
    const ITEM_APPLY_STATUS_FALSE = 0; //不适用
    const ITEM_APPLY_STATUS_TRUE = 1; //适用

    /**
     * 巡检项点评整改
     */
    const ITEM_CORRECTION_STATUS_CLOSE = 0; //关闭
    const ITEM_CORRECTION_STATUS_OPEN = 1; //开启

    /**
     * 巡检项整改 0默认待整改 1已整改即已关闭
     */
    const ITEM_COMMENT_FINISHED_DEFAULT = 0; //待整改
    const ITEM_COMMENT_FINISHED_WAIT = 1; //待复核
    const ITEM_COMMENT_FINISHED_TRUE = 2; //已整改-即已关闭

    /**
     * 巡检项整改，通过状态
     */
    const ITEM_COMMENT_PASS_DEFAULT = 0; //默认
    const ITEM_COMMENT_PASS_FAIL = 1; //未通过
    const ITEM_COMMENT_PASS_TRUE = 2; //已通过

    /**
     * 发送通知来源
     */
    const NOTIFY_SOURCE_PUBLISH = 1; //发布巡检
    const NOTIFY_SOURCE_SUBMIT_PHOTO = 2; //提交现场照片
    const NOTIFY_SOURCE_SUBMIT_INSPECTOR = 3; //巡检员-提交巡检
    const NOTIFY_SOURCE_SUBMIT_REVIEW = 4; //复核人-提交复核
    const NOTIFY_SOURCE_SUBMIT_BACK = 5; //退回
    const NOTIFY_SOURCE_CORRECTION = 6; //问题整改人提交整改
    const NOTIFY_SOURCE_CORRECTION_PREVIEW = 7; //问题复核人提交复核

    /**
     * 通知跳转
     */
    const NOTIFY_JUMP_TYPE_STORE = 1; //通知转门店
    const NOTIFY_JUMP_TYPE_INSPECTOR = 2; //通知转巡检员
    const NOTIFY_JUMP_TYPE_REVIEW = 3; //通知转复核人
    const NOTIFY_JUMP_TYPE_BACK = 4; //退回转门店
    const NOTIFY_JUMP_TYPE_CARBON = 5; //通知转巡检项目的抄送人
    const NOTIFY_JUMP_TYPE_CORRECTION = 6; //整改人提交巡检，通知复核人（即通知巡检任务巡检员）
    const NOTIFY_JUMP_TYPE_CORRECTION_REVIEW = 7; //问题复核人提交时，给整改人发通知
    const NOTIFY_JUMP_TYPE_INSPECTOR_SUBMIT = 8; //巡检员提交巡检时，给整改人发送通知

    public function setInspectorType($inspectorType)
    {
        $this->inspectorType = $inspectorType;
        return $this;
    }

    public function setCreator($creator)
    {
        $this->creator = $creator;
        return $this;
    }

    public function getCreator()
    {
        return $this->creator ?: $this->creator();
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

    public function setLimit($limit)
    {
        $this->limit = $limit;
        return $this;
    }

    public function getLimit()
    {
        return $this->limit ?: 100;
    }

    /**
     * 定位设置保存
     *
     * @param array $record
     * @return array
     * @throws DatabaseException
     */
    public function locationSetting($record)
    {

        return $record;
    }
}
