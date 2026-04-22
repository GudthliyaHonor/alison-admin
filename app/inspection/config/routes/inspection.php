<?php
/**
 * 巡检2.0 routs.
 * User: sw
 * Date: 2024/11/27
 * Time: 15:46
 */

return [

    'POST /inspection/location/setting' => [
        'description' => '巡检设置-定位设置',
        'contributors' => 'sw',
        'controller' => '/Inspection/location',
        'inputs' => [
            'record' => ['type' => 'InspectionLocationRecord', 'description' => 'location_enabled、各验证规则、distance_limit_meters、upload_camera/upload_album'],
        ]
    ],
];
