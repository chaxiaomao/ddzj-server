<?php

namespace common\components\phpqrcode;

use QRcode;
use Yii;
use yii\helpers\FileHelper;

class QrcodeHelper
{
    private static $instance;

    public static function getInstance()
    {
        // Check is $_instance has been set
        if (!isset(self::$instance)) {
            // Creates sets object to instance
            self::$instance = new QrcodeHelper();
        }
        // Returns the instance
        return self::$instance;
    }

    public function __construct()
    {
        // require_once \Yii::getAlias('@common') . '/components/phpqrcode/qrlib.php';
        include(\Yii::getAlias('@common') . '/components/phpqrcode/qrlib.php');
    }

    public function echoDefaultCode($content)
    {
        QRcode::png($content);
    }

    public function getTempCodeUrl($content)
    {
        $storeDir = \Yii::getAlias('@appimage/store');
        $accessDir = DIRECTORY_SEPARATOR . 'temp' . DIRECTORY_SEPARATOR . date('Ymd');
        $fullDir = $storeDir . $accessDir;

        if (!file_exists($fullDir)) {
            FileHelper::createDirectory($fullDir, 0777, true);
        }
        $filename = DIRECTORY_SEPARATOR . md5($content) . '.png';
        $accessUrl = Yii::$app->params['config']['upload']['accessUrl'] . $accessDir . $filename;
        $saveFilename = $fullDir . $filename;
        if (file_exists($saveFilename)) {
            return $accessUrl;
        }

        // generating
        QRcode::png($content, $saveFilename, QR_ECLEVEL_L, 6, 2);
        return $accessUrl;
    }

}