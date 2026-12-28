<?php

namespace frontend\modules\User\controllers;

use common\rest\models\c2\statics\ResponseDatum;
use frontend\controllers\BaseController;
use frontend\models\WxLoginForm;
use Yii;

class DefaultController extends BaseController
{
    protected function verbs()
    {
        return array_merge(parent::verbs(), ['wx-login' => ['POST'], 'policy' => ['GET']]);
    }

    /** Codex：用小程序登录凭证注册或登录用户。 */
    public function actionWxLogin(): array
    {
        Yii::$app->response->headers->set('Cache-Control', 'no-store');
        $form = new WxLoginForm();
        $form->load(Yii::$app->request->bodyParams, '');
        return ResponseDatum::getSuccessDatum($form->login());
    }
    /** Codex：读取当前发布的用户协议和隐私政策。 */
    public function actionPolicy($key): array
    {
        return ResponseDatum::getSuccessDatum(\frontend\models\SignupProfile::policy(is_string($key) ? $key : ''));
    }
}