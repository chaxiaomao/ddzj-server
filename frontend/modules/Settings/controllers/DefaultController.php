<?php

namespace frontend\modules\Settings\controllers;

use common\rest\models\c2\statics\ResponseDatum;
use frontend\controllers\BaseController;
use Yii;

class DefaultController extends BaseController
{
    protected function verbs()
    {
        return ['index' => ['GET', 'HEAD']];
    }

    /** Codex：仅返回明确允许公开的配置字段。 */
    public function actionIndex()
    {
        $settings = Yii::$app->settings;
        return ResponseDatum::getSuccessDatum([
            'customerService' => [
                'extInfo' => ['url' => trim((string) $settings->get('wechat_customer_service_url', ''))],
                'corpId' => trim((string) $settings->get('wechat_customer_service_corp_id', '')),
            ],
        ]);
    }
}
