<?php

/**
 * Key framework.
 *
 * @package Key
 * @copyright 2016 keylogic.com
 * @version 0.1.0
 * @link http://www.keylogic.com
 */

namespace App\Common;


use App\Models\File\UrlSignGenerater;
use App\Models\LearningPack;
use App\Models\LearningPlan;
use InvalidArgumentException;
use Key\Database\Mongodb;
use Key\Database\MongoManager;
use Key\Exception\AppException;
use Key\Log\LoggerManager;
use Key\Queue\QueueManager;

class BaseModel extends \Key\Abstracts\BaseModel
{

    use OperationLogger;

    const FILTER_BETWEEN = 1;
    const FILTER_EQUAL = 2;
    const FILTER_NO_EQUAL = 3;
    const FILTER_BEFORE = 4;
    const FILTER_AFTER = 5;
    const FILTER_CONTAIN = 6;
    const FILTER_ABOVE = 7;
    const FILTER_BELOW = 8;

    const SCOPE_USER = 0;
    const SCOPE_ACCOUNT = 1;
    const SCOPE_ALL = 2;

    const REVOKE_NOT = 0; // 不可撤销
    const REVOKE_CAN = 1; // 支持撤销
    const REVOKE_SUCCESS = 2; // 已经撤销
    const REVOKE_IN_PROGRESS = 3; // 正在撤销中

    /**
     * 模块 op_module
     */
    const MODULE_EMPLOYEE = 'employee'; // 员工
    const MODULE_DEPARTMENT = 'department'; // 部门
    const MODULE_PERMISSION = 'permission'; // 角色
    const MODULE_EXAM = 'exam'; // 考试
    const MODULE_CLASS = 'class'; // 智能班级
    const MODULE_PLAN = 'plan'; // 学习计划
    const MODULE_PACK = 'package'; // 学习包
    const MODULE_BETTER = 'course_pack'; // 成长地图
    const MODULE_TOPIC = 'topic_pack'; // 专题型
    const MODULE_MAP = 'map'; // 知识学习地图
    const MODULE_POSITION_MAP = 'position_map'; // 岗位学习地图
    const MODULE_LEARNER = 'learner'; // 学员
    const MODULE_COURSE = 'course'; // 课程
    const MODULE_COURSE_REPOSITORY = 'course_repository'; // 课程库
    const MODULE_MEMBER_POINT = 'member_point'; // 积分
    const MODULE_LEARNING_INTERACTION = 'interaction'; // 互动
    const MODULE_LEARNING_PROJECT = 'learning_project'; // 多班次

    const MODULE_NAMES_ZH = [
        self::MODULE_EMPLOYEE => '员工',
        self::MODULE_DEPARTMENT => '部门',
        self::MODULE_PERMISSION => '角色',
        self::MODULE_EXAM => '考试',
        self::MODULE_CLASS => '班级',
        self::MODULE_COURSE => '课程',
        self::MODULE_COURSE_REPOSITORY => '课程库',
        self::MODULE_MEMBER_POINT => '积分',
    ];

    /**
     * 操作类型 op
     */
    const OP_CREATE = 1;
    const OP_UPDATE = 2;
    const OP_DELETE = 3;
    const OP_VIEW = 4;
    const OP_IMPORT = 5;
    const OP_EXPORT = 6;
    const OP_PUBLISH = 7;
    const OP_COPY = 8;
    const OP_END = 9;
    const OP_DISABLE = 10;
    const OP_PUT_TOP = 11;
    const OP_CANCEL_TOP = 12;
    const OP_NOTIFY = 13;
    const OP_LOCK = 14;
    const OP_UNLOCK = 15;
    const OP_REMOVE = 16;
    const OP_REVOKE = 17; // 恢复
    const OP_CANCEL = 18; // 取消

    const OP_NAMES = [
        self::OP_CREATE => 'create',
        self::OP_UPDATE => 'update',
        self::OP_DELETE => 'delete',
        self::OP_VIEW => 'view',
        self::OP_IMPORT => 'import',
        self::OP_EXPORT => 'export',
        self::OP_PUBLISH => 'publish',
        self::OP_COPY => 'copy',
        self::OP_END => 'end',
        self::OP_PUT_TOP => 'put_top',
        self::OP_CANCEL_TOP => 'cancel_top',
        self::OP_NOTIFY => 'notify',
        self::OP_REMOVE => 'remove',
        self::OP_REVOKE => 'revoke', // 恢复
        self::OP_CANCEL => 'cancel', // 取消
    ];

    /**
     * 执行动作 op_detail
     * 
     * 101 ~ 299 考试 
     * 301 ~ 399 班级&&学习计划
     * 401 ~ 499 学习包
     * 501 ~ 599 betterU
     * 601 ~ 699 专题型学习包
     * 701 ~ 729 阶段
     * 731 ~ 759 任务
     * 781 ~ 799 互动
     * 801 ~ 850 学员
     * 901 ~ 999 知识学习地图
     * 1001 ~ 1099 岗位学习地图
     */
    const OP_DETAIL_EXAM_CREATE = 101; // 新增考试
    const OP_DETAIL_EXAM_UPDATE = 102; // 编辑考试
    const OP_DETAIL_EXAM_UPDATE_PASS_LINE = 103; // 修改及格线
    const OP_DETAIL_EXAM_UPDATE_SCORE_SET = 104; // 成绩设置
    const OP_DETAIL_EXAM_UPDATE_PAPER = 105; // 更换试卷
    const OP_DETAIL_EXAM_PUBLISH = 106; // 发布考试
    const OP_DETAIL_EXAM_DELETE = 107; // 删除考试
    const OP_DETAIL_EXAM_END = 108; // 结束考试
    const OP_DETAIL_EXAM_END_CANCEL = 109; // 取消结束
    const OP_DETAIL_EXAM_ENROLL_OPEN = 110; // 开启报名
    const OP_DETAIL_EXAM_ENROLL_CLOSE = 111; // 关闭报名
    const OP_DETAIL_EXAM_ENROLL_SETTING = 112; // 报名设置
    const OP_DETAIL_EXAM_ENROLL_AUDIT = 113; // 报名审核
    const OP_DETAIL_EXAM_ADD_EMPLOYEE = 114; // 添加学员
    const OP_DETAIL_EXAM_DELETE_EMPLOYEE_ONE = 115; // 单条学员
    const OP_DETAIL_EXAM_DELETE_EMPLOYEE_BATCH = 116; // 批量删除
    const OP_DETAIL_EXAM_REMOVE_EMPLOYEE = 117; // 清空学员
    const OP_DETAIL_EXAM_SEND_NOTIFICATION = 118; // 发送通知
    const OP_DETAIL_EXAM_SEND_NOTIFICATION_CANCEL = 119; // 取消通知
    const OP_DETAIL_EXAM_SEND_APPROVE_SETTING = 120; // 修改批阅
    const OP_DETAIL_EXAM_COPY = 121; // 考试复制

    const OP_DETAIL_CLASS_CREATE = 301; // 新增班级
    const OP_DETAIL_CLASS_EDIT = 302; // 编辑班级
    const OP_DETAIL_CLASS_END = 303; // 结束班级
    const OP_DETAIL_CLASS_DELETE = 304; // 删除班级
    const OP_DETAIL_PROJECT_CREATE = 305; // 新增多班次
    const OP_DETAIL_PROJECT_DELETE = 306; // 删除多班次

    const OP_DETAIL_PACK_CREATE = 401; // 新增学习包
    const OP_DETAIL_PACK_EDIT = 402; // 编辑学习包
    const OP_DETAIL_PACK_END = 403; // 结束学习包
    const OP_DETAIL_PACK_DELETE = 404; // 删除学习包

    const OP_DETAIL_BETTERU_CREATE = 501; // 新增成长地图
    const OP_DETAIL_BETTERU_EDIT = 502; // 编辑成长地图
    const OP_DETAIL_BETTERU_END = 503; // 结束成长地图
    const OP_DETAIL_BETTERU_DELETE = 504; // 删除成长地图

    const OP_DETAIL_TOPIC_CREATE = 601; // 新增专题型学习包
    const OP_DETAIL_TOPIC_EDIT = 602; // 编辑专题型学习包
    const OP_DETAIL_TOPIC_END = 603; // 结束专题型学习包
    const OP_DETAIL_TOPIC_DELETE = 604; // 删除专题型学习包

    const OP_DETAIL_GROUP_CREATE = 701; // 新增阶段
    const OP_DETAIL_GROUP_EDIT = 702; // 编辑阶段
    const OP_DETAIL_GROUP_DELETE = 703; // 删除阶段

    const OP_DETAIL_TASK_CREATE = 731; // 新增任务
    const OP_DETAIL_TASK_EDIT = 732; // 编辑任务
    const OP_DETAIL_TASK_OFFLINE_TEACHING_END = 733; // 结束面授课任务
    const OP_DETAIL_TASK_EXAM_DELETE = 734; // 删除考试任务
    const OP_DETAIL_TASK_WORK_DELETE = 735; // 删除作业任务
    const OP_DETAIL_TASK_COURSE_DELETE = 736; // 删除课程任务
    const OP_DETAIL_TASK_KNOWLEDGE_DELETE = 737; // 删除文档任务
    const OP_DETAIL_TASK_ASSESS_DELETE = 738; // 删除评估任务
    const OP_DETAIL_TASK_OFFLINE_ASSESSMENT_DELETE = 739; // 删除线下考核任务

    const OP_DETAIL_INTERACTION_CREATE = 781; // 新增互动
    const OP_DETAIL_INTERACTION_EDIT = 782; // 编辑互动
    const OP_DETAIL_INTERACTION_DELETE = 783; // 删除互动

    const OP_DETAIL_LEARNER_CREATE = 801; // 新增学员
    const OP_DETAIL_LEARNER_DELETE = 802; // 删除学员
    const OP_DETAIL_LEARNER_CLEAR = 803; // 清空学员

    const OP_DETAIL_MAP_CREATE = 901; // 新增知识学习地图
    const OP_DETAIL_MAP_EDIT = 902; // 编辑知识学习地图
    const OP_DETAIL_MAP_END = 903; // 结束知识学习地图
    const OP_DETAIL_MAP_DELETE = 904; // 删除知识学习地图

    const OP_DETAIL_POSITION_MAP_CREATE = 1001; // 新增岗位学习地图
    const OP_DETAIL_POSITION_MAP_EDIT = 1002; // 编辑岗位学习地图
    const OP_DETAIL_POSITION_MAP_END = 1003; // 结束岗位学习地图
    const OP_DETAIL_POSITION_MAP_DELETE = 1004; // 删除岗位学习地图


    const OP_NAMES_DETAIL_ZH = [
        self::OP_CREATE => '创建',
        self::OP_UPDATE => '编辑',
        self::OP_DELETE => '删除',
        self::OP_VIEW => '查看',
        self::OP_IMPORT => '导入',
        self::OP_EXPORT => '导出',
        self::OP_PUBLISH => '发布',
        self::OP_COPY => '复制',
        self::OP_END => '结束',
        self::OP_DISABLE => '禁用',
        self::OP_PUT_TOP => '置顶',
        self::OP_CANCEL_TOP => '取消置顶',
        self::OP_NOTIFY => '通知',
        self::OP_LOCK => '锁定',
        self::OP_UNLOCK => '解锁',
        self::OP_REMOVE => '移除',
        self::OP_REVOKE => '恢复', // 恢复
        self::OP_CANCEL => '取消', // 取消

        // 考试 101 ~299
        self::OP_DETAIL_EXAM_CREATE => '新增考试', // 新增考试
        self::OP_DETAIL_EXAM_UPDATE => '编辑考试', // 编辑考试
        self::OP_DETAIL_EXAM_UPDATE_PASS_LINE => '修改及格线', // 修改及格线
        self::OP_DETAIL_EXAM_UPDATE_SCORE_SET => '成绩设置', // 成绩设置
        self::OP_DETAIL_EXAM_UPDATE_PAPER => '更换试卷', // 更换试卷
        self::OP_DETAIL_EXAM_PUBLISH => '发布考试', // 发布考试
        self::OP_DETAIL_EXAM_DELETE => '删除考试', // 删除考试
        self::OP_DETAIL_EXAM_END => '结束考试', // 结束考试
        self::OP_DETAIL_EXAM_END_CANCEL => '取消结束', // 取消结束
        self::OP_DETAIL_EXAM_ENROLL_OPEN => '开启报名', // 开启报名
        self::OP_DETAIL_EXAM_ENROLL_CLOSE => '关闭报名', // 关闭报名
        self::OP_DETAIL_EXAM_ENROLL_SETTING => '报名设置', // 报名设置
        self::OP_DETAIL_EXAM_ENROLL_AUDIT => '报名审核', // 报名审核
        self::OP_DETAIL_EXAM_ADD_EMPLOYEE => '添加学员', // 添加学员
        self::OP_DETAIL_EXAM_DELETE_EMPLOYEE_ONE => '单条删除', // 单条删除
        self::OP_DETAIL_EXAM_DELETE_EMPLOYEE_BATCH => '批量删除', // 批量删除
        self::OP_DETAIL_EXAM_REMOVE_EMPLOYEE => '清空学员', // 清空学员
        self::OP_DETAIL_EXAM_SEND_NOTIFICATION => '发送通知', // 发送通知
        self::OP_DETAIL_EXAM_SEND_NOTIFICATION_CANCEL => '取消通知', // 取消通知
        self::OP_DETAIL_EXAM_SEND_APPROVE_SETTING => '修改批阅', // 修改批阅

        self::OP_DETAIL_CLASS_CREATE => '新增班级', // 新增班级
        self::OP_DETAIL_CLASS_EDIT => '编辑班级', // 编辑班级
        self::OP_DETAIL_CLASS_END => '结束班级', // 结束班级
        self::OP_DETAIL_CLASS_DELETE => '删除班级', // 删除班级
        self::OP_DETAIL_PROJECT_CREATE => '新增多班次', // 新增多班次
        self::OP_DETAIL_PROJECT_DELETE => '删除多班次', // 删除多班次

        self::OP_DETAIL_PACK_CREATE => '新增学习包', // 新增学习包
        self::OP_DETAIL_PACK_EDIT => '编辑学习包', // 编辑学习包
        self::OP_DETAIL_PACK_END => '结束学习包', // 结束学习包
        self::OP_DETAIL_PACK_DELETE => '删除学习包', // 删除学习包

        self::OP_DETAIL_BETTERU_CREATE => '新增成长地图', // 新增成长地图
        self::OP_DETAIL_BETTERU_EDIT => '编辑成长地图', // 编辑成长地图
        self::OP_DETAIL_BETTERU_END => '结束成长地图', // 结束成长地图
        self::OP_DETAIL_BETTERU_DELETE => '删除成长地图', // 删除成长地图

        self::OP_DETAIL_TOPIC_CREATE => '新增专题型学习包', // 新增专题型学习包
        self::OP_DETAIL_TOPIC_EDIT => '编辑专题型学习包', // 编辑专题型学习包
        self::OP_DETAIL_TOPIC_END => '结束专题型学习包', // 结束专题型学习包
        self::OP_DETAIL_TOPIC_DELETE => '删除专题型学习包', // 删除专题型学习包

        self::OP_DETAIL_GROUP_CREATE => '新增阶段', // 新增阶段
        self::OP_DETAIL_GROUP_EDIT => '编辑阶段', // 编辑阶段
        self::OP_DETAIL_GROUP_DELETE => '删除阶段', // 删除阶段

        self::OP_DETAIL_TASK_CREATE => '新增任务', // 新增任务
        self::OP_DETAIL_TASK_EDIT => '编辑任务', // 编辑任务
        self::OP_DETAIL_TASK_OFFLINE_TEACHING_END => '结束面授课任务', // 结束面授课任务
        self::OP_DETAIL_TASK_EXAM_DELETE => '删除考试任务', // 删除考试任务
        self::OP_DETAIL_TASK_WORK_DELETE => '删除作业任务', // 删除作业任务
        self::OP_DETAIL_TASK_COURSE_DELETE => '删除课程任务', // 删除课程任务
        self::OP_DETAIL_TASK_KNOWLEDGE_DELETE => '删除文档任务', // 删除文档任务
        self::OP_DETAIL_TASK_ASSESS_DELETE => '删除评估任务', // 删除评估任务
        self::OP_DETAIL_TASK_OFFLINE_ASSESSMENT_DELETE => '删除线下考核任务', // 删除线下考核任务

        self::OP_DETAIL_INTERACTION_CREATE => '新增互动', // 新增互动
        self::OP_DETAIL_INTERACTION_EDIT => '编辑互动', // 编辑互动
        self::OP_DETAIL_INTERACTION_DELETE => '删除互动', // 删除互动

        self::OP_DETAIL_LEARNER_CREATE => '新增学员', // 新增学员
        self::OP_DETAIL_LEARNER_DELETE => '删除学员', // 删除学员
        self::OP_DETAIL_LEARNER_CLEAR => '清空学员', // 清空学员

        self::OP_DETAIL_MAP_CREATE => '新增知识学习地图', // 新增知识学习地图
        self::OP_DETAIL_MAP_EDIT => '编辑知识学习地图', // 编辑知识学习地图
        self::OP_DETAIL_MAP_END => '结束知识学习地图', // 结束知识学习地图
        self::OP_DETAIL_MAP_DELETE => '删除知识学习地图', // 删除知识学习地图

        self::OP_DETAIL_POSITION_MAP_CREATE => '新增岗位学习地图', // 新增岗位学习地图
        self::OP_DETAIL_POSITION_MAP_EDIT => '编辑岗位学习地图', // 编辑岗位学习地图
        self::OP_DETAIL_POSITION_MAP_END => '结束岗位学习地图', // 结束岗位学习地图
        self::OP_DETAIL_POSITION_MAP_DELETE => '删除岗位学习地图', // 删除岗位学习地图

        // 模块名称 701 ~ 899
    ];

    protected $user;
    protected $account;
    /** @var int User ID */
    protected $uid = 0;
    /** @var int Account ID */
    protected $aid = 0;
    /** @var int Employee ID */
    protected $eid = 0;

    protected $currentLanguage;

    // 是否忽略权限过滤
    protected $withoutACL = false;

    // 忽略次要部门条件
    protected $ignoreP2nd = false;

    final public function __construct($app)
    {
        Sequence::$app = $app;

        if ($app->offsetExists('__CONSOLE__')) {
            $this->aid = $app->offsetExists(Constants::SESSION_KEY_CURRENT_ACCOUNT_ID) ? $app[Constants::SESSION_KEY_CURRENT_ACCOUNT_ID] : 0;
            $this->uid = 0;
            $this->eid = $app->offsetExists(Constants::SESSION_KEY_CURRENT_EMPLOYEE_ID) ? $app[Constants::SESSION_KEY_CURRENT_EMPLOYEE_ID] : 0;
        } else {

            $isAuth = true;
            $isLogin = false;
            if ($app->offsetExists(Constants::CURRENT_ROUTE)) {
                /** @var \Key\Route $route */
                $route = $app[Constants::CURRENT_ROUTE];
                $isAuth = $route->isAuth();
                // error_log('>>>>>>isAuth>>>>>' . var_export($isAuth, true));
                // error_log('>>>>>>path>>>>>' . $route->getUri()->getPath());
                $isLogin = endsWith($route->getUri()->getPath(), '/user/login');
            }

            if ($isAuth || !$isLogin) {
                $session = $app['session'];
                $this->user = $session->get(Constants::SESSION_USR_KEY, null);
                $this->account = $session->get(Constants::SESSION_KEY_PC_ACCOUNT, null);

                $this->uid = ArrayGet($this->user, 'id', 0);
                $this->aid = $session->get(Constants::SESSION_KEY_CURRENT_ACCOUNT_ID, 0);
                $this->eid = $session->get(Constants::SESSION_KEY_CURRENT_EMPLOYEE_ID, 0);
            } else {
                $this->uid = 0;
                $this->aid = 0;
                $this->eid = 0;
            }
        }

        $this->setTimezoneByClient($app);

        parent::__construct($app);
    }

    public function getEnv()
    {
        if ($this->app->offsetExists('ENV_MODEL')) {
            return $this->app['ENV_MODEL'];
        }
        return false;
    }

    /**
     * Mock the account.
     *
     * @param int $aid
     * @param int $eid
     */
    public function mock($aid, $eid = 0)
    {
        $this->aid = $aid;
        $this->app['__CONSOLE__'] = 1;
        $this->app[Constants::SESSION_KEY_CURRENT_ACCOUNT_ID] = $aid;
        if ($eid && is_null($this->eid)) {
            $this->eid = $eid;
            $this->app[Constants::SESSION_KEY_CURRENT_EMPLOYEE_ID] = $eid;
        }
        return $this;
    }

    /**
     * Get the global Mongodb connection.
     * 
     * @return Mongodb
     */
    protected function getGlobalConnection()
    {
        return $this->app['mongodb_global'];
    }

    /**
     * Get the Master Mongodb connection.
     * 
     * @return Mongodb
     */
    protected function getMongoMasterConnection()
    {
        $dbConnector = new DBConnector($this->app);
        if ($this->app->offsetExists(Constants::SESSION_KEY_CURRENT_ACCOUNT_ID)) {
            $dbConnector->setupById((int) $this->app[Constants::SESSION_KEY_CURRENT_ACCOUNT_ID]);
        } elseif ($this->aid) {
            $dbConnector->setupById($this->aid);
        }
        return $this->app['mongodb'];
    }

    /**
     * Get the Secondary Mongodb connection.
     * 
     * @return Mongodb
     */
    protected function getMongoSecondaryConnection()
    {
        if ($this->app->offsetExists('mongodb_secondary')) {
            return $this->app['mongodb_secondary'];
        }

        $this->app['mongodb_secondary'] = function($container) {
            $dbConnector = new DBConnector($container);
            $aid = $container->offsetExists(Constants::SESSION_KEY_CURRENT_ACCOUNT_ID) ? $container[Constants::SESSION_KEY_CURRENT_ACCOUNT_ID] : $this->aid;
            $info = $dbConnector->getConnectionById($aid);
            $conn = new Mongodb($info['uri'], $info['database']);
            $conn->setReadPreference(\Mongodb\Driver\ReadPreference::SECONDARY_PREFERRED);
            return $conn;
        };
        return $this->app['mongodb_secondary'];
    }

    /**
     * Set the withoutACL attr.
     *
     * @param bool $withoutACL
     * @return $this
     */
    public function setWithoutACL($withoutACL)
    {
        $this->withoutACL = !!$withoutACL;
        return $this;
    }

    /**
     * Set ignore p2nd state.
     * @param bool $ignoreP2nd
     * @return $this
     */
    public function setIgnoreP2nd($ignoreP2nd)
    {
        $this->ignoreP2nd = !!$ignoreP2nd;
        return $this;
    }

    /**
     * Get language.
     *
     * @return string Language key, such as 'en', 'zh-CN', 'zh-TW', etc
     */
    public function getLanguage()
    {
        return $this->app->offsetExists('locale') ? $this->app['locale'] : env('APP_LANGUAGE_DEFAULT', 'zh-CN');
    }

    /**
     * Translates the given key using the application's translator.
     *
     * @param string $key The translation key
     * @param array $replace Placeholder replacements
     * @param string|null $locale The target locale
     * @return string The translated string
     */
    public function t($key, $replace = [], $locale = null)
    {
        /** @var \Key\Translation\Translator $translator */
        $translator = $this->app['translator'];
        return $translator->get($key, $replace, $locale);
    }

    /**
     * Get lowercase language name.
     * Note: Convert charactar '-' to '_'
     * 
     * @return string
     */
    public function getLowerCaseLanguage()
    {
        return strtolower(str_replace('-', '_', $this->getLanguage()));
    }

    public function getClientTimezone($app)
    {
        /** @var \Key\Http\Request $request */
        $request = $app ? $app['request'] : $this->app['request'];
        if ($request) {
            $tzOffset = method_exists($request, 'getHeaderLine')
                ? $request->getHeaderLine('App-TZ-Offset')
                : $request->header('App-TZ-Offset');
            if (!is_null($tzOffset) && strlen($tzOffset) != 0) {
                return timezone_name_from_abbr('', $tzOffset * 60, false);
            }
        }
        return env('APP_DEFAULT_TIMEZONE', 'Asia/Shanghai');
    }

    public function setTimezoneByClient($app)
    {
        $timezone = $this->getClientTimezone($app);
        date_default_timezone_set($timezone);
    }

    /**
     * Get REST data from URL.
     *
     * @param string $uri Micro service API, such as '/dictionary/view'
     * @param string $serviceName Micro service name, such as 'dictionary'
     * @param array $params API parameters
     * @param string $method Require method, example: GET, POST, etc
     * @return string|bool
     * @throws AppException
     */
    protected function getRestData($uri, $serviceName, $params = array(), $method = RestModel::REQ_GET)
    {
        $restModel = new RestModel($this->app);
        return $restModel->getRestData($uri, $serviceName, $params, $method);
    }

    /**
     * Log the message.
     *
     * @param mixed $msg
     * @param string $level one of trace/info/debug/warn/error/fatal
     */
    protected function log($msg, $level = 'debug')
    {
        $this->logV2($msg, null, $level);
    }

    /**
     * Log the message to the file.
     *
     * @param string $msg
     * @param string $logName Log file name
     * @param string $level one of trace/info/debug/warn/error/fatal
     */
    protected function logV2($msg, $logName = 'console', $level = 'debug', $traceLimit = 2)
    {
        $appName = $logName ?: ($this->app->offsetExists('appName') ? $this->app['appName'] : 'console');
        $logger = LoggerManager::getFileInstance($appName);
        if (method_exists($logger, $level)) {
            $debugInfo = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, $traceLimit);
            $func = $debugInfo[$traceLimit - 1]['function'];
            $msg = sprintf(
                '[%s][%s:%s] %s',
                $this->app && $this->app->offsetExists('request_id') ? $this->app['request_id'] : '_',
                get_called_class(),
                $func,
                is_string($msg) ? $msg : json_encode($msg)
            );
            $logger->{$level}($msg);
        } else {
            throw new InvalidArgumentException('Invalid logger level: ' . $level);
        }
    }

    /**
     * Check the value if unique.
     *
     * @param array $pairs
     * @param string $collection Mongodb collection name
     * @param array|null $pre Pre-conditions
     * @param array|null $fields Result fields
     * @return array
     */
    public function unique($pairs, $collection, $pre = null, $fields = null)
    {
        if (!is_array($pairs) || !$pairs || count($pairs) == 0) {
            throw new InvalidArgumentException('Invalid field name, it must be a non-empty array(key-value pair).');
        }

        $condition = array(
            'aid' => $this->aid,
            'status' => static::ENABLED
        );

        if ($pre && is_array($pre)) {
            $condition = array_merge($condition, $pre);
        }

        if (count($pairs) === 1) {
            $condition = array_merge($condition, $pairs);
        } else {
            $ors = array();
            foreach ($pairs as $key => $val) {
                $ors[] = array(
                    $key => $val
                );
            }

            $condition['$or'] = $ors;
        }

        if (is_array($fields) && $fields) {
            $newFields = $fields;
        } else {
            $newFields = array('_id' => 0, 'id' => 1);
        }

        $db = MongoManager::getInstance($this->app);
        return $db->fetchAll($collection, $condition, 0, 3, array(), $newFields);
    }

    /**
     * For exporting main document data.
     * @see \App\Exports\MainDocumentExport::getRows()
     *
     * @param null|\Key\Records\Pagination $pagination
     * @return array
     */
    public function getExportRows($pagination = null)
    {
        return array();
    }

    /**
     * Exports sub document data.
     * @see \App\Exports\SubDocumentExport::getRows()
     *
     * @param string $name Sub document name
     * @param null|\Key\Records\Pagination $pagination
     * @return array
     */
    public function getExportSubRows($name, $pagination = null)
    {
        return array();
    }

    /**
     * For data import.
     *
     * @param int $id
     * @param array $record
     * @return bool
     */
    public function updateDocument($id, $record)
    {
        return true;
    }

    /**
     * For data import.
     *
     * @param array $keyPairs Sub document key-value pairs for update condition
     * @param array $main Condition for main document
     * @param array $record Sub document data
     * @param string $subTarget Sub document name
     * @return bool
     */
    public function updateSubDocument($keyPairs, $main, $record, $subTarget)
    {
        if (!is_array($keyPairs) || count($keyPairs) == 0) {
            throw new InvalidArgumentException('Invalid KeyPairs, it must be a non-empty array.');
        }

        if (!is_array($main) || count($main) == 0) {
            throw new InvalidArgumentException('Invalid Records, it must be a non-empty array.');
        }

        if (!is_array($record) || count($record) == 0) {
            throw new InvalidArgumentException('Invalid Records, it must be a non-empty array.');
        }

        return true;
    }

    /**
     * Create main document.
     *
     * @param \Key\Abstracts\BaseRecord $record Main document data
     * @return bool
     * @throws AppException
     */
    public function createDocument($record)
    {
        throw new AppException('createDocument not implementation');
    }

    /**
     * For data import.
     *
     * @param array $main Condition for main document
     * @param array $record Sub document data
     * @param string $subTarget Sub document name
     * @return bool
     */
    public function createSubDocument($main, $record, $subTarget)
    {
        return true;
    }

    /**
     * Delete the data.
     *
     * @param string $collection Collection name, for example: account
     * @param array $condition For example: ['id' => 1000]
     * @param bool $absolute If true, the rows matched will be deleted from DB
     * @return bool
     */
    public function deleteByCondition($collection, $condition = [], $absolute = false)
    {
        $db = $this->getMongoMasterConnection();
        if ($absolute) {
            $db->delete($collection, $condition);
        } else {
            $db->update($collection, $condition, [
                '$set' => [
                    'status' => static::DISABLED,
                    'updated' => Mongodb::getMongoDate()
                ]
            ]);
        }
        return true;
    }

    /**
     * Validate the data defined in the resource of the collection schema.
     *
     * @param array $pieces Resource definition, for example: `employee:name`
     * @param array $params Condition parameters
     * @param array $fields Returns the fields
     * @return mixed
     */
    public function handleResource($pieces, $params, $fields)
    {
        if (!is_array($pieces) || count($pieces) == 0) {
            throw new InvalidArgumentException('[BaseModel] Invalid pieces, it must have 1 value in the array at least');
        }

        $name = $pieces[0];
        $attr = isset($pieces[1]) ? $pieces[1] : '';
        $condition = array(
            'aid' => $this->aid,
            'status' => static::ENABLED
        );

        $newFields = array();
        if ($fields) {
            if ($attr) {
                foreach ($params as $key => $val) {
                    $condition[$key] = $val;
                }
                $newFields = array(
                    $name => 1,
                    $attr => 1,
                    $attr . '.$' => 1
                );
                $newFields = array_merge($fields, $newFields);

                $data = $this->getResourcedData($condition, $newFields);
                if ($data && $data[$attr]) {

                    if ($fields) {
                        $newData = array();
                        foreach ($fields as $key => $val) {
                            if (strpos($key, '.') === false) {
                                $newData[$key] = $data[$key];
                            } else {
                                $arr = explode('.', $key);
                                $newData[$key] = $data[$attr][0][$arr[1]];
                            }
                        }
                        return $newData;
                    } else {
                        return $data[$attr];
                    }
                }
            } else {

                foreach ($params as $key => $val) {
                    $condition[$key] = trim($val);
                }
                foreach ($fields as $key => $val) {
                    $newFields[$key] = $val;
                }
                $newFields[$name] = 1;

                $data = $this->getResourcedData($condition, $newFields);
                if ($data && isset($data[$name])) {

                    if ($fields) {
                        $newData = array();
                        foreach ($fields as $key => $val) {
                            if (isset($data[$key])) {
                                $newData[$key] = $data[$key];
                            }
                        }

                        return $newData;
                    } else {
                        return $data;
                    }
                }
            }
        }

        return array();
    }

    /**
     * Get the data for resource.
     *
     * @param array $condition
     * @param array $fields
     * @return array|null
     */
    protected function getResourcedData($condition, $fields)
    {
        error_log('[BaseModel] Fetch the data for resource');
        return null;
    }

    /**
     * Get the department for model object.
     *
     * @return bool
     * @throws AppException
     */
    public function getDepartmentAcl()
    {
        throw new AppException('You must override the base function.');
    }

    /**
     * For relationship update
     *
     * @param array $pairs Update data pair, such as array('name' => 'xyz')
     * @param array $props Update condition
     * @param int $scope Updating scope
     * @throws AppException
     */
    public function updateRelated($pairs, $props, $scope = self::SCOPE_ACCOUNT)
    {
        throw new AppException('You must override the base function.');
    }

    /**
     * @param string $queue
     * @param QueueMessage $message
     * @return bool
     */
    public function publishToQueue($queue, $message)
    {
        if (empty($queue)) {
            throw new InvalidArgumentException('Queue name is required');
        }

        $manager = new QueueManager($this->app);
        $connector = $manager->getDefaultConnector();
        if ($connector) {
            $connector->setQueue($queue);
            $connector->publish($message);
            $connector->close();
            return true;
        } else {
            $this->log('[BaseModel]Queue connector init fail');
        }
        return false;
    }

    /**
     * Trigger event for handling.
     *
     * @param string $eventName Event name, such as 'employee:updated'
     * @param array $params Event arguments for handling
     * @param string $callback Callback for handled
     * @param boolean $forceSync If true, use sync mode to run
     * @param string|string[] $additionalModules Load additional module to load classes
     * @return void
     */
    final public function triggerEvent($eventName, $params = [], $callback = null, $forceSync = false, $additionalModules = null)
    {

        if (!$eventName) {
            throw new InvalidArgumentException('Event is required');
        }

        try {
            $additionalEvents = [];
            $module = null;
            if ($additionalModules) {
                if (!is_array($additionalModules)) {
                    $additionalModules = [$additionalModules];
                }
                foreach ($additionalModules as $additionalModule) {
                    $bootstrapFile = APPS_PATH . DS . $additionalModule . DS . 'bootstrap.php';
                    error_log('[triggerEvent] loading ' . $bootstrapFile);
                    /** @var \Key\Foundation\Module $module */
                    $module = require($bootstrapFile);

                    $moduleEvents = include(APPS_PATH . DS . $additionalModule . DS . 'config' . DS . 'events.php');
                    if ($moduleEvents && is_array($moduleEvents)) {
                        $additionalEvents = array_merge($additionalEvents, $moduleEvents);
                    }

                    if (!$asyncMode) {
                        // load module classes
                        $module->registerClasses($this->app, true, true);
                    }
                }
            }

            if (!isset($this->app['config']['app.events'])) {
                if ($this->app->offsetExists('appName')) {
                    $appName = $this->app['appName'];
                    // $appConfig = include(APPS_PATH . DS . $appName . DS . 'config' . DS . 'app.php');
                    // $events = ArrayGet($appConfig, 'events');
                    $eventFile = APPS_PATH . DS . $appName . DS . 'config' . DS . 'events.php';
                    if (file_exists($eventFile)) {
                        $events = include($eventFile);
                    }
                } else {
                    error_log('[triggerEvent] appName not set: ' . $eventName);
                    $events = [];
                }
            } else {
                $events = $this->app['config']['app.events'];
            }
            $events = array_merge($additionalEvents, $events ?: []);

            $asyncMode = !$forceSync && env('EVENT_HANDLER_RULE') == 'ASYNC';

            $handlers = ArrayGet($events, $eventName);
            if ($handlers) {
                if ($asyncMode) {
                    $message = new QueueMessage($this->aid, $this->eid, [
                        'handlers' => $handlers,
                        'params' => $params,
                    ]);
                    if ($module) {
                        $message->setAppModule($module);
                    }
                    $message->setAdditionalModules($additionalModules);
                    $this->publishToQueue(Constants::QUEUE_MODEL_EVENTS, $message);
                } else {
                    foreach ($handlers as $handler) {
                        // $this->log('[triggerEvent] event fired: ' . $handler);
                        $pieces = explode('::', $handler);
                        $className = $pieces[0];
                        $method = $pieces[1];
                        if (class_exists($className)) {
                            $class = new $className($this->app);
                            if (method_exists($class, $method)) {
                                $result = call_user_func_array(array($class, $method), array_values($params));
                                if ($callback) {
                                    call_user_func($callback, $result, $className, $method);
                                }
                            } else {
                                $this->log(sprintf('method %s not found in class %s', $method, $className));
                            }
                        } else {
                            $this->log(sprintf('classname %s not found', $className));
                        }
                    }
                }
            }
        } catch (\Exception $ex) {
            error_log('[triggerEvent] Exception ' . $ex->getCode() . ' ' . $ex->getMessage());
        }
    }

    /**
     * Check if object used.
     *
     * @param string $handlerName
     * @param array $params
     * @return boolean
     */
    public function checkIfUsed($handlerName, $params = [])
    {
        if ($handlerName) {
            if (!isset($this->app['config']['app.checks'])) {
                $appName = $this->app['appName'];
                $checks = include(APPS_PATH . DS . $appName . DS . 'config' . DS . 'checks.php');
            } else {
                $checks = $this->app['config']['app.checks'];
            }
            if (isset($checks[$handlerName])) {
                $check = $checks[$handlerName];

                $requireModules = $check['modules'] ?? [];
                if ($requireModules) {
                    foreach ($requireModules as $moduleName) {
                        /** @var \Key\Foundation\Module $module */
                        $module = require(APPS_PATH . DS . $moduleName . DS . 'bootstrap.php');
                        // load module classes
                        $module->registerClasses($this->app, true, true);
                    }
                }

                $passState = $check['pass'];
                $handles = $check['handles'];
                $results = [];
                foreach ($handles as $handle) {
                    $exploded = explode('::', $handle);
                    $className = $exploded[0];
                    $method = $exploded[1];
                    if (class_exists($className)) {
                        $class = new $className($this->app);
                        if (method_exists($class, $method)) {
                            $result = call_user_func_array(array($class, $method), $params);
                            if ($passState == 1 && $result === true) {
                                return true;
                            }
                            $results[] = $result;
                        } else {
                            throw new AppException(sprintf('Method %s not found in class %s', $method, $className));
                        }
                    } else {
                        throw new AppException(sprintf('Class %s not found', $className));
                    }
                }
                if ($passState == 2) {
                    $filtered = array_filter($results);
                    if (count($filtered) == count($results)) {
                        return true;
                    }
                }
            }
            return false;
        }
        return false;
    }



    protected function getDBConnectionByAccountId($aid = 0)
    {
        if ($aid) {
            $connector = new DBConnector($this->app);
            $connector->setupById($aid);
        }
        return $this->getMongoMasterConnection();
    }

    /**
     * 华丽的分割线
     *
     * 示例如下
     *
     *   echo divider(1);
     *   echo partLine(1) . '├─ 读取 Excel 文件' . PHP_EOL;
     *   echo divider(1, false);
     *
     * @param integer $line_level 【0 默认：顶部】, 基于foreach【1 第一层】【2 第二层】...
     * @param bool $is_header 【true 头部】【false 底部】
     * @return string
     */
    protected function divider($line_level = 0, $is_header = true, $num = 17)
    {
        // 默认分割线
        if ($line_level == 0) {
            return $this->partLine($num, '────') . PHP_EOL;
        }

        $str = $is_header ? '┌───' : '└───';

        $header_str = $this->partLine($line_level - 1);
        $footer_str = $this->partLine($num - $line_level, '────');

        return $header_str . $str . $footer_str . PHP_EOL;
    }

    /**
     * 部分 分割线
     *
     * @param integer $line_level
     * @param string $one 循环的单元
     * @return string
     */
    protected function partLine($line_level = 0, $one = '    ')
    {
        if ($line_level == 0) {
            return '';
        }

        return $one . $this->partLine($line_level - 1, $one);
    }

    public function handleUrlSignList(&$result, $key = 'cover')
    {
        if ($result) {
            $signGen = new UrlSignGenerater($this->app);
            foreach ($result as &$value) {
                if (isset($value[$key])) {
                    $value[$key] = $value[$key] ? $signGen->sign($value[$key]) : '';
                }
            }
        }
    }

    public function addUrlSignRow(&$result, $key = 'cover')
    {
        if (isset($result[$key])) {
            $signGen = new UrlSignGenerater($this->app);
            $result[$key] = $result[$key] ? $signGen->sign($result[$key]) : '';
        }
    }

    public function delUrlSignRow(&$result, $key = 'cover')
    {
        if (isset($result[$key])) {
            $signGen = new UrlSignGenerater($this->app);
            $result[$key] = $signGen->removeSignedParams($result[$key]);
        }
    }

    public function getModuleKey($learning_id, $type, &$module, &$learning_name)
    {
        if (in_array($type, LearningPack::PROJECT_TYPES)) {
            if (!$learning_name) {
                $modelLearningPack = new LearningPack($this->app);
                $project = $modelLearningPack->isExist($learning_id, [], $type);
                $learning_name = $project['name'];
            }
            switch ($type) {
                case Constants::LEARNING_COURSE_PACK:
                    $module = self::MODULE_BETTER;
                    break;
                case Constants::LEARNING_SPECIAL_TOPIC_PACK:
                    $module = self::MODULE_TOPIC;
                    break;
                case Constants::LEARNING_MAP:
                    $module = self::MODULE_MAP;
                    break;
                case Constants::LEARNING_POSITION:
                    $module = self::MODULE_POSITION_MAP;
                    break;
                default:
                    $module = self::MODULE_PACK;
                    break;
            }
        } else {
            if (!$learning_name) {
                $modelLearningPlan = new LearningPlan($this->app);
                $project = $modelLearningPlan->isExist($learning_id);
                $learning_name = $project['name'];
            }
            if ($type == Constants::LEARNING_PLAN) {
                $module = self::MODULE_PLAN;
            } else {
                $module = self::MODULE_CLASS;
            }
        }
    }
}
