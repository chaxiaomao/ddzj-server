<?php

namespace service\modules\Wechat\controllers;

use common\components\Wechat\WXBizDataCrypt;
use common\models\c2\entity\FeUser;
use common\rest\models\c2\statics\ResponseDatum;
use service\rest\controllers\AuthController;
use Yii;
use yii\web\Controller;

/**
 * Default controller for the `wechat` module
 */
class DefaultController extends AuthController
{

    // public $enableCsrfValidation = false;

    public function actionDecodeProfile()
    {
        /** @var FeUser $user */
        $user = Yii::$app->user->identity;

        $ext = json_decode($user->ext, true);

        $appid = \Yii::$app->params['wechat']['miniAppid'];
        $sessionKey = isset($ext['min_session_key']) ? $ext['min_session_key'] : '';
        $encryptedData = Yii::$app->request->post('encryptedData', '');
        $iv = Yii::$app->request->post('iv', '');

        $pc = new WXBizDataCrypt($appid, $sessionKey);
        $errCode = $pc->decryptData($encryptedData, $iv, $data);

        if ($errCode == 0) {
            print('解密内容：' . "\n");
            print($data . "\n");
        } else {
            print($errCode . "\n");
        }
    }


}
