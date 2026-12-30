<?php

namespace frontend\modules\User\controllers;

use common\rest\models\c2\statics\ResponseDatum;
use frontend\controllers\BaseController;
use frontend\models\OfficialWechat;
use Yii;

/** Codex：提供公众号授权和网页 JS-SDK 配置。 */
class WechatH5Controller extends BaseController
{
    protected function verbs()
    {
        return ['authorize' => ['POST'], 'login' => ['POST'], 'signature' => ['POST']];
    }

    public function actionAuthorize(): array
    {
        Yii::$app->response->headers->set('Cache-Control', 'no-store');
        return ResponseDatum::getSuccessDatum(OfficialWechat::begin(Yii::$app->request->post('url')));
    }

    public function actionLogin(): array
    {
        Yii::$app->response->headers->set('Cache-Control', 'no-store');
        return ResponseDatum::getSuccessDatum(OfficialWechat::login(Yii::$app->request->post('code'), Yii::$app->request->post('state')));
    }

    public function actionSignature(): array
    {
        return ResponseDatum::getSuccessDatum(OfficialWechat::signature(Yii::$app->request->post('url')));
    }
}
