<?php

namespace service\modules\Wechat\controllers;

use common\components\Wechat\Wechatpayment;
use common\helpers\CodeGenerator;
use common\models\c2\entity\UnlockPostsOrder;
use common\models\c2\entity\VipOrder;
use common\models\c2\statics\PayOrderState;
use common\models\c2\statics\PayType;
use common\rest\models\c2\statics\ResponseDatum;
use service\models\c2\entity\FeUser;
use service\rest\controllers\AuthController;
use Yii;
use yii\web\HttpException;
use yii\web\Response;

/**
 * Default controller for the `wechat` module
 */
class OrderController extends AuthController
{

    public function actionQuery($id, $type = 'vip_order')
    {
        if ($type == 'vip_order') {
            $model = VipOrder::findOne($id);
            if ($model && $model->updateSearchResult()) {
                return ResponseDatum::getSuccessDatum(['order' => $model, 'user' => FeUser::findOne(Yii::$app->user->id)]);
            }
        }

        if ($type == 'unlock_posts_order') {
            $model = UnlockPostsOrder::findOne($id);
            if ($model && $model->updateSearchResult()) {
                return ResponseDatum::getSuccessDatum(['order' => $model]);
            }
        }

        return ResponseDatum::getErrorDatum(isset($model) ? ['order' => $model] : null);
    }

}
