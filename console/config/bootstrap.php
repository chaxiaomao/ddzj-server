<?php


//// 简单注册一个垃圾wxsdk
spl_autoload_register(function ($className) {
    // 检查命名空间是否以指定的命名空间开头
    if (strpos($className, 'WeChatPay\\') === 0) {
        // 将命名空间中的反斜杠替换为目录分隔符，并加上文件扩展名
        $fileName = str_replace('\\', DIRECTORY_SEPARATOR, $className) . '.php';
        // print_r($fileName);

        // 拼接文件的完整路径
        $filePath = Yii::getAlias('@common') . DIRECTORY_SEPARATOR . 'components' . DIRECTORY_SEPARATOR . 'wxsdk' . DIRECTORY_SEPARATOR . $fileName;
        // print_r($filePath);

        // 检查文件是否存在，并包含文件
        if (file_exists($filePath)) {
            include_once $filePath;
        }
    }
});