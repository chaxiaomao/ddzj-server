<?php


if (YII_ENV_DEV) {
    define('BACKEND_BASE_URL', 'http://localhost:21080');
    define('FRONTEND_BASE_URL', 'http://localhost:20080');
    define('IMAGE_BASE_URL', 'http://localhost:22080');
    define('YZJS_URL', 'https://www.yzjs.com');
    define('FRONTEND_BASE_API', 'http://localhost:20080');
    define('FRONTEND_BASE_URL_COM', 'https://www.zycz.com');
    define('OPEN_BASE_URL', 'http://localhost:20080');
} elseif (YII_ENV_TEST) {
    define('BACKEND_BASE_URL', 'https://be-api.silujs.com');
    define('FRONTEND_BASE_URL', 'https://fe-test.silujs.com');
    define('IMAGE_BASE_URL', 'https://appimg.silujs.com');
    define('YZJS_URL', 'https://www.yzjs.com');
    define('FRONTEND_BASE_URL_COM', 'https://www.zycz.com');
    define('FRONTEND_BASE_API', 'https://fe-test.silujs.com');
    define('OPEN_BASE_URL', 'https://openapi.zycz.com');
} elseif (YII_ENV_PROD) {
    define('BACKEND_BASE_URL', 'https://be-api.zycz.cn');
    define('FRONTEND_BASE_URL', 'https://www.zycz.cn');
    define('FRONTEND_BASE_URL_COM', 'https://www.zycz.com');
    define('IMAGE_BASE_URL', 'https://appimg.zycz.cn');
    define('YZJS_URL', 'https://www.yzjs.com');
    define('FRONTEND_BASE_API', 'https://fe0.zycz.cn');
    define('OPEN_BASE_URL', 'https://openapi.zycz.com');
}
Yii::setAlias('@common', dirname(__DIR__));
Yii::setAlias('@frontend', dirname(dirname(__DIR__)) . '/frontend');
Yii::setAlias('@backend', dirname(dirname(__DIR__)) . '/backend');
Yii::setAlias('@appimage', dirname(dirname(__DIR__)) . '/appimage');
Yii::setAlias('@console', dirname(dirname(__DIR__)) . '/console');
Yii::setAlias('@service', dirname(dirname(__DIR__)) . '/service'); ////// 大坑

require_once Yii::getAlias('@common') . '/components/alisdk/aliyun-oss/autoload.php';

// spl_autoload_register(function ($className) {
//     // 检查命名空间是否以指定的命名空间开头
//     if (strpos($className, 'OSS\\') === 0) {
//         // 将命名空间中的反斜杠替换为目录分隔符，并加上文件扩展名
//         $fileName = str_replace('\\', DIRECTORY_SEPARATOR, $className) . '.php';
//         // print_r($fileName);
//
//         // 拼接文件的完整路径
//         $filePath = Yii::getAlias('@common') . DIRECTORY_SEPARATOR . 'components' . DIRECTORY_SEPARATOR . 'alisdk' . DIRECTORY_SEPARATOR . 'aliyun-oss' . DIRECTORY_SEPARATOR. 'src' . DIRECTORY_SEPARATOR . $fileName;
//         // print_r($filePath);
//
//         // 检查文件是否存在，并包含文件
//         if (file_exists($filePath)) {
//             include_once $filePath;
//         }
//     }
// });