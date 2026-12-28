<?php

$params = array_merge(
    require __DIR__ . '/../../common/config/params.php',
    require __DIR__ . '/../../common/config/params-local.php',
    require __DIR__ . '/params.php',
    require __DIR__ . '/params-local.php'
);
// get config of urlManager from frontend for correctly create urls in console app
$frontend = require(__DIR__ . '/../../frontend/config/main.php');

return [
    'id' => 'app-console',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'controllerNamespace' => 'console\controllers',
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'controllerMap' => [
        'fixture' => [
            'class' => 'yii\console\controllers\FixtureController',
            'namespace' => 'common\fixtures',
          ],
        'sitemap' => [
            'class' => 'console\components\demi\sitemap\SitemapController',
            'modelsPath' => '@console/models/sitemap', // Sitemap-data models directory
            'modelsNamespace' => 'console\models\sitemap', // Namespace in [[modelsPath]] files
            'savePathAlias' => '@frontend/web', // Where would be placed the generated sitemap-files
            'sitemapFileName' => 'sitemap.xml', // Name of main sitemap-file in [[savePathAlias]] directory
        ],
    ],
    'components' => [
        'authManager' => ['class' => \backend\modules\Admin\components\manager\DbManager::class],
        'urlManager' => array_merge($frontend['components']['urlManager'], [
            'baseUrl' => 'https://www.zycz.cn',
            // 'baseUrl' => 'http://localhost:20080',
        ]),
        'log' => [
            // 'enabled' => false,
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                'backendLog' => [
                    'class' => 'yii\log\FileTarget',
                    'logFile' => "@runtime/logs/console_info.log",
                    'categories' => ['application'],
                    'levels' => ['info'],
                    // belows setting will keep the log fresh
                    'maxFileSize' => 0,
                    'maxLogFiles' => 0,
                ],
                'db' => [
                    'class' => 'yii\log\DbTarget',
                    'levels' => ['error'],
                    // 'logVars' => [],
                ],
                // 'backendSql' => [
                //     'class' => 'yii\log\FileTarget',
                //     'logFile' => "@runtime/logs/backend_sql.log",
                //     'categories' => ['yii\db\*'],
                //     'levels' => ['info'],
                // ],
            ],
        ],
    ],
    'params' => $params,
];
