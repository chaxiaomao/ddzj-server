<?php

$params = yii\helpers\ArrayHelper::merge(
    require(__DIR__ . '/../../common/config/params.php'), require(__DIR__ . '/params.php')
);
$params = array_merge(
    require __DIR__ . '/../../common/config/params.php',
    require __DIR__ . '/../../common/config/params-local.php',
    require __DIR__ . '/params.php',
    require __DIR__ . '/params-local.php'
);

return [
    'id' => 'app-service',
    'basePath' => dirname(__DIR__),
    'language' => 'zh-CN',
    'bootstrap' => ['log'],
    'controllerNamespace' => 'service\controllers',
    'modules' => require(__DIR__ . '/modules.php'),
    'components' => [
        'formatter' => [
            'dateFormat' => 'Y-M-d',
        ],
        'request' => [
            'csrfParam' => '_csrf-service',
            'class' => 'cza\base\components\web\Request',
            // !!! insert a secret key in the following (if it is empty) - this is required by cookie validation
            'cookieValidationKey' => 'DB0uq8cLjtKgh9YYwm4cEZmXEQNrTZav',
            'parsers' => [
                'application/json' => 'yii\web\JsonParser',
            ]
        ],
        'user' => [
            'class' => 'service\components\User',
            // 'identityClass' => 'common\models\User',
            'identityClass' => 'service\models\c2\entity\FeUser',
            'enableAutoLogin' => true,
            'identityCookie' => ['name' => '_identity-service', 'httpOnly' => true],
        ],
        'session' => [
            // this is the name of the session cookie used for login on the frontend
            'name' => 'advanced-service',
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                // http://www.kkh86.com/it/yii2/guide-base2-log.html
                [
                    'class' => 'yii\log\FileTarget',
                    'logFile' => "@runtime/logs/api_info.log",
                    'categories' => ['application'],
                    'levels' => ['info'],
                    // belows setting will keep the log fresh
                    'maxFileSize' => 0,
                    'maxLogFiles' => 0,
                ],
                [
                    'class' => 'yii\log\DbTarget',
                    // 'class' => 'yii\log\FileTarget',
                    // 'logFile' => '@runtime/logs/error.'.date('Ymd').'.log',
                    'levels' => ['error'],
                    'except' => [
                        'yii\web\HttpException:404',
                        'yii\web\HttpException:401',
                    ],
                ],
            ],
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'enableStrictParsing' => false,
            'rules' => require(__DIR__ . '/seo.php'),
        ],
        // 'view' => [
        //     'theme' => [
        //         'basePath' => '@app/themes/' . CZA_FRONTEND_THEME,
        //         'baseUrl' => '@web/themes/' . CZA_FRONTEND_THEME,
        //         'pathMap' => [
        //             '@app/views' => ['@app/themes/' . CZA_FRONTEND_THEME,],
        //             '@app/modules' => '@app/themes/' . CZA_FRONTEND_THEME . '/modules', // module's theme
        //             '@app/widgets' => '@app/themes/' . CZA_FRONTEND_THEME . '/widgets', // widget's theme
        //         ],
        //     ],
        // ],
    ],
    'params' => $params,
];
