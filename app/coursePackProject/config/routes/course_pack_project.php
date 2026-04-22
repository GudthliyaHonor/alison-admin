<?php
/**
 * 成长地图routs.
 * User: sw
 * Date: 2023/06/02
 * Time: 15:46
 */

return [

    /***********PC端*************/
    'POST /learning/course/package/project' => [
        'description' => '新增成长地图',
        'contributors' => 'sw',
        'controller' => '/CoursePackProject/create',
        'inputs' => [
            'type' => ['type' => 'int', 'default' => 25],
            'record' => ['type' => 'CoursePackProject'],
        ]
    ],
];
