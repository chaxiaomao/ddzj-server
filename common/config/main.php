<?php

defined('PROJECT_ROOT') or define('PROJECT_ROOT', dirname(dirname(__DIR__)));

$vendorDir = PROJECT_ROOT . '/vendor';

return [
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
        '@mdm/admin' => '@vendor/mdmsoft/yii2-admin',
    ],
    'language' => 'zh-CN',
    'timeZone'=>'Asia/Shanghai',
    'vendorPath' => $vendorDir,
    'extensions' => require($vendorDir . '/cza/yii2-base/extensions.php'),
    'components' => [

        'settings' => ['class' => 'common\components\Settings',],

        'cache' => [
            'class' => 'yii\caching\FileCache',
        ],

        'redis' => require(__DIR__ . '/redis.php'),

        // 'mongodb' => [
        //     'class' => '\yii\mongodb\Connection',
        //     'dsn' => 'mongodb://root:123456@mongodb:27017/zycz',
        // ],

        // 'log' => [
        //     'traceLevel' => YII_DEBUG ? 3 : 0,
        //     'targets' => [
        //         'db' => [
        //             'class' => 'yii\log\DbTarget',
        //             'levels' => ['error', 'warning'],
        //             // 'logVars' => [],
        //         ],
        //         'file' => [
        //             'class' => 'yii\log\FileTarget',
        //             'levels' => ['trace', 'info'],
        //             // 'categories' => ['yii\*'],
        //         ],
        //     ],
        // ],

        'i18n' => [
            'translations' => [
                'app*' => [
                    'class' => 'yii\i18n\PhpMessageSource',
                    'fileMap' => [
                        'app' => 'app.php',
                        'app.c2' => 'c2.php',
                        'app.sms' => 'sms.php',
                        'app.rest' => 'rest.php',
                    ],
                ],
            ],
        ],

        'oss' => [
            'class' => \common\components\alisdk\AliOssApiClient::class,
            'config' => [
                'endpoint' => 'oss-cn-huhehaote.aliyuncs.com',
                'bucket' => 'shanchuang',
                'bucketId' => 'LTAI5tDEFVM5g1qX78ZVFqwA',
                'bucketSecret' => 'qtJOKyVHOPagNILP1OPTNRJx1353ox',
                'ramAccessKeyId' => 'LTAI5tAFCauDqpJMydUp4JJ1',
                'ramAccessKeySecret' => 'r4NXlnjzjlMcIvrEcrckfZk1mgeWnv',
            ],
        ],

    ],
];
