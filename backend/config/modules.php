<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2019/3/22
 * Time: 15:47
 */

return [

    'admin' => [
        'class' => 'backend\modules\Admin\Module',
        // 'class' => 'mdm\admin\Module',
        // 'layout' => 'left-menu', // it can be '@path/to/your/layout'.
        'controllerMap' => [
            // 'assignment' => [
            //     'class' => 'mdm\admin\controllers\AssignmentController',
            // ],
        ],
        'menus' => [
            'assignment' => [
                'label' => 'Grand Access' // change label
            ],
            'route' => null, // disable menu route
        ],
        // 'mainLayout' => '@app/themes/' . CZA_BACKEND_THEME . '/layouts/main.php'
    ],

    'gridview' => [
        'class' => 'kartik\grid\Module',
        'downloadAction' => '/gridview/export/download',
        'i18n' => []
    ],


    // 'sys' => ['class' => 'backend\modules\Sys\Module',],
    // 'rbac' => [
    //     'class' => 'backend\modules\Sys\modules\Rbac\Module',
    //     'permission' => 'P_System',
    // ],

    // 'log-reader' => [
    //     'class' => 'zhuravljov\yii\logreader\Module',
    //     'aliases' => [
    //         'backend Errors' => '@backend/runtime/logs/backend_debug.log',
    //         'backend Info' => '@backend/runtime/logs/backend_info.log',
    //         'Console Errors' => '@backend/runtime/logs/app.log',
    //
    //     ],
    // ],

    /*  CZA & Kartik Public Service Modules, Begin ** */
    'common-resource' => [
        'class' => 'backend\modules\CommonResource\Module',
    ],
    'attachments' => [
        'class' => 'cza\base\modules\Attachments\Module',
    ],
    'treemanager' => [
        'class' => '\kartik\tree\Module',
    ],


    'blind-box-party' => [
        'class' => 'backend\\modules\\BlindBoxParty\\Module',
    ],
    'fe-user' => [
        'class' => 'backend\modules\FeUser\Module',
    ],
    'search-keyword' => [
        'class' => 'backend\modules\SearchKeyword\Module',
    ],
    'company' => [
        'class' => 'backend\modules\Company\Module',
    ],
    'industry' => [
        'class' => 'backend\modules\Industry\Module',
    ],
    'banner' => [
        'class' => 'backend\modules\Banner\Module',
    ],
    'news' => [
        'class' => 'backend\modules\News\Module',
    ],
    'project' => [
        'class' => 'backend\modules\Project\Module',
    ],
    'terms' => [
        'class' => 'backend\modules\Terms\Module',
    ],
    'engineering' => [
        'class' => 'backend\modules\Engineering\Module',
    ],
    'posts-meta' => [
        'class' => 'backend\modules\PostsMeta\Module',
    ],
    'project-application' => [
        'class' => 'backend\modules\ProjectApplication\Module',
    ],
    'promo' => [
        'class' => 'backend\modules\Promo\Module',
    ],
    'vip' => [
        'class' => 'backend\modules\Vip\Module',
    ],
    'partner' => [
        'class' => 'backend\modules\Partner\Module',
    ],
    /*  CZA & Kartik Public Service Modules, End ** */
];