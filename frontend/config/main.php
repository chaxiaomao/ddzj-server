<?php
defined('CZA_FRONTEND_THEME') or define('CZA_FRONTEND_THEME', 'classic');
// $params = yii\helpers\ArrayHelper::merge(
//     require(__DIR__ . '/../../common/config/params.php'), require(__DIR__ . '/params.php')
// );
$params = array_merge(
    require __DIR__ . '/../../common/config/params.php',
    require __DIR__ . '/../../common/config/params-local.php',
    require __DIR__ . '/params.php',
    require __DIR__ . '/params-local.php'
);
$config = [
    'id' => 'app-frontend',
    'basePath' => dirname(__DIR__),
    'language' => 'zh-CN',
    'bootstrap' => ['log'],
    'controllerNamespace' => 'frontend\controllers',
    'modules' => require(__DIR__ . '/modules.php'),
    'components' => [
        // 'wechat' => [
        //     'class' => common\components\Wechat\Wechat::className(),
        //     'agentReturnUrl' => "{$params['config']['wechat']['authReturnUrl']}?r={$params['config']['wechat']['hostUrl']}{$params['config']['wechat']['returnRoute']}",
        // ],
        'formatter' => [
            'dateFormat' => 'Y-M-d',
        ],
        'request' => [
            'csrfParam' => '_csrf-frontend',
            // 'csrfParam' => '_csrf.zyjs.com',
            'class' => 'cza\base\components\web\Request',
            'parsers' => [
                'application/json' => 'yii\web\JsonParser',
            ]
        ],
        'user' => [
            'class' => 'frontend\components\User',
            'identityClass' => 'frontend\models\c2\entity\FeUser',
            'enableAutoLogin' => true,
            'identityCookie' => ['name' => '_identity-frontend', 'httpOnly' => true],
        ],
        'session' => [
            // this is the name of the session cookie used for login on the frontend
            'name' => 'zyjs-frontend',
            // 'class' => 'yii\web\Session',
            // 'cookieParams' => ['lifetime' => 3 * 24 *60 * 60]
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            // 'flushInterval' => 3,
            'targets' => [
                'errorLog' => [
                    'class' => 'yii\log\DbTarget',
                    'levels' => ['error'],
                    'except' => [
                        'yii\web\HttpException:404',
                        'yii\web\HttpException:401',
                        'yii\web\HttpException:402',
                    ],
                    // 'exportInterval' => 3,
                    // 'logTable' => '{{%log}}',
                ],
                'frontendLog' => [
                    'class' => 'yii\log\FileTarget',
                    'logFile' => "@runtime/logs/frontend_info.log",
                    'categories' => [
                        'application'
                        // 'yii\db\*',
                        // 'yii\web\HttpException:*',
                    ],
                    'levels' => [
                        'info',
                        // 'trace',
                    ],
                    // belows setting will keep the log fresh
                    'maxFileSize' => 0,
                    'maxLogFiles' => 0,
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
            // 'suffix' => '.html',
            'rules' => array_merge(
                require(__DIR__ . '/seo.php'),
                require(__DIR__ . '/blacklist.php')
            ),
        ],
        'view' => [
            'theme' => [
                'basePath' => '@app/themes/' . CZA_FRONTEND_THEME,
                'baseUrl' => '@web/themes/' . CZA_FRONTEND_THEME,
                'pathMap' => [
                    '@app/views' => ['@app/themes/' . CZA_FRONTEND_THEME,],
                    '@app/modules' => '@app/themes/' . CZA_FRONTEND_THEME . '/modules', // module's theme
                    '@app/widgets' => '@app/themes/' . CZA_FRONTEND_THEME . '/widgets', // widget's theme
                ],
            ],
        ],
        // 'on beforeRequest' => function ($event) {
        //     Yii::$app->language = Yii::$app->session->get('language', 'zh-CN');
        // },
        'i18n' => [
            'translations' => [
                'app*' => [
                    'class' => 'yii\i18n\PhpMessageSource',
                    // 'basePath' => '@app/messages',
                    // 'sourceLanguage' => 'en-US',
                    'fileMap' => [
                        'app' => 'app.php',
                        'app.c2' => 'c2.php',
                        'app.sms' => 'sms.php',
                        'app.rest' => 'rest.php',
                    ],
                ],
            ],
        ],
    ],
    'params' => $params,
];

if (YII_DEBUG) {
    // configuration adjustments for 'dev' environment
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => 'yii\debug\Module',
        'allowedIPs' => ['*'],
        'panels' => [
            'views' => ['class' => 'cza\base\components\panels\debug\ViewsPanel'],
        ],
    ];

    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => 'yii\gii\Module',
        'allowedIPs' => ['*'],
        'generators' => [ //here
            'crud' => [ // generator name
                'class' => 'cza\gii\generators\crud\Generator', // generator class
                'templates' => [ //setting for out templates
                    '[BO] CCA2-Default' => '@cza/gii/generators/crud/bo-default', // template name => path to template
                    '[BO] CCA2 Popup' => '@cza/gii/generators/crud/bo-popup',
                    'Yii Default' => '@yii/gii/generators/crud/default', // template name => path to template
                ]
            ],
            'controller' => ['class' => 'yii\gii\generators\controller\Generator'],
            'form' => ['class' => 'yii\gii\generators\form\Generator'],
            'extension' => ['class' => 'yii\gii\generators\extension\Generator'],
            //            'model' => ['class' => 'yii\gii\generators\model\Generator'],
            'model' => ['class' => 'cza\gii\generators\model\Generator'],
        ],
    ];
}

return $config;