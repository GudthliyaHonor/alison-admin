<?php
/**
 * 巡检2.0 定位设置
 */

namespace Inspection\Records;

use Key\Abstracts\BaseRecord;

class InspectionLocationRecord extends BaseRecord
{
    protected $fields = [
        /** 定位总开关 0关 1开 */
        'location_enabled' => ['type' => 'int', 'enum' => [0, 1], 'default' => 0],
        /** 提交现场照片时要求定位 */
        'require_on_store_photo' => ['type' => 'int', 'enum' => [0, 1], 'default' => 0],
        /** 发起巡检时要求定位 */
        'require_on_inspection_start' => ['type' => 'int', 'enum' => [0, 1], 'default' => 0],
        /** 提交巡检时要求定位 */
        'require_on_inspection_submit' => ['type' => 'int', 'enum' => [0, 1], 'default' => 0],
        /** 是否启用与门店距离限制 */
        'distance_limit_enabled' => ['type' => 'int', 'enum' => [0, 1], 'default' => 0],
        /** 与门店距离上限（米） */
        'distance_limit_meters' => ['type' => 'int', 'default' => 200],
        /** 允许拍照上传 */
        'upload_camera' => ['type' => 'int', 'enum' => [0, 1], 'default' => 1],
        /** 允许从相册选择 */
        'upload_album' => ['type' => 'int', 'enum' => [0, 1], 'default' => 1],
    ];
}
