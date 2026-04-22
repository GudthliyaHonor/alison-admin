<?php
/**
 * 成长地图.
 *
 * User: sw
 * Date: 2023/06/02
 * Time: 9:32
 */

namespace CoursePackProject\Records;

use Key\Abstracts\BaseRecord;

class CoursePackProject extends BaseRecord
{
    protected $fields = [
        'no' => ['type' => 'string', 'description' => '编号'],
        'name' => ['type' => 'string', 'description' => '名称'],
        'task_mode' => ['type' => 'int', 'default' => 1, 'enum' => [0, 1], 'description' => '任务模式 0-无阶段模式 1-有阶段模式'],
        'unlock' => ['type' => 'int', 'default' => 0, 'enum' => [0, 1], 'description' => '阶段解锁 0-不勾选 1-勾选'],
        'term_type' => ['type' => 'int', 'default' => 1, 'description' => '1-按阶段设置学习期限 2-按学习包设置学习期限'],
        'organization' => ['type' => 'array', 'description' => '所属组织'],
        'show_type' => ['type' => 'int', 'default' => 1, 'enum' => [1, 2], 'description' => '可见范围 1-全公司 2-指定范围'],
        'show_range' => ['type' => 'array', 'description' => '可见范围'],
        'template_type' => ['type' => 'int', 'description' => '路径图模板'],
        'is_show' => ['type' => 'int', 'default' => 1, 'enum' => [0, 1], 'description' => '状态 1-开启 0-关闭'],
        'monitor' => ['type' => 'array', 'description' => '管理员 [{id:1,type:0,name:"人"},{id:1,type:3,name:"人群"}]', 'default' => []],
        'certificate' => [
            'type' => 'array',
            'description' => '颁发证书',
            'detail' => [
                'auto_certificate' => ['type' => 'int', 'description' => '开启自动颁发证书 0否1是', 'default' => 0],
                'certificate' => ['type' => 'array', 'description' => '证书信息', 'default' => [],
//                    数据内容如下
//                      'detail' => [
//                           'id' => ['type' => 'int', 'description' => '证书id', 'default' => 0],
//                           'name' => ['type' => 'string', 'description' => '证书名称', 'default' => ''],
//                      ]
                ],
                'auto_cond' => ['type' => 'array', 'description' => '颁发规则', 'default' => [],
//                    数据内容如下
//                    'detail' => [
//                        'rate_check' => ['type' => 'int', 'description' => '根据学习完成率 0否 1是', 'default' => 1],
//                        'learning_rate' => ['type' => 'float', 'description' => '大于等于', 'default' => 0],
//                    ]
                ],
            ],
            'default' => []
        ],
        'is_symbol' => [
            'type' => 'int',
            'description' => '开启颁发勋章 0否 1是',
            'default' => 0
        ],
        'symbol' => [
            'type' => 'array',
            'description' => '颁发勋章',
            'detail' => [
                'id' => ['type' => 'int', 'description' => '', 'default' => 0],
                'name' => ['type' => 'string', 'description' => '勋章名称', 'default' => ''],
            ],
            'default' => []
        ],
        'stalker' => [
            'type' => 'array',
            'description' => '跟踪员 [{id:1,type:0,name:"人"},{id:1,type:3,name:"人群"}]',
            'default' => []
        ],
        'auto_sync_map_to_node' => [
            'type' => 'int',
            'description' => '自动，无差别同步地图学员到所有节点上',
            'display' => '0-否 1-是',
            'default' => 0,
            'enum' => [0, 1],
        ],
        'auto_set_current_node' => [
            'type' => 'int',
            'description' => '系统自动设置学员的当前节点（需在节点上设置相关标准；后续可以手动调整学员的当前节点）',
            'display' => '0-否 1-是',
            'default' => 0,
            'enum' => [0, 1],
        ],
        'auto_join_node' => [
            'type' => 'int',
            'description' => '学员可以自行加入其当前节点的前序和后续节点',
            'display' => '0-否 1-是',
            'default' => 0,
            'enum' => [0, 1],
        ],
        'join_pre_num' => [
            'type' => 'int',
            'description' => '当前节点的前序节点数',
            'display' => '0-所有 其他数字-表示可加入的节点数',
            'default' => 0,
        ],
        'join_next_num' => [
            'type' => 'int',
            'description' => '当前节点的后序节点数',
            'display' => '0-所有 其他数字-表示可加入的节点数',
            'default' => 0,
        ],
        'auto_sync_node_to_pack' => [
            'type' => 'int',
            'description' => '节点学员自动同步到节点下学习包中',
            'default' => 0,
            'enum' => [0, 1],
        ],
        'applicable_status' => [
            'type' => 'int',
            'description' => '自动加人开关 0关闭 1开启',
            'default' => 0
        ],
        'applicable_ignore_status' => [
            'type' => 'int',
            'description' => '开启排除人员 0-否 1-是',
            'default' => 0
        ],
    ];
}
