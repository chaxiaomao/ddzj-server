<?php

namespace service\modules\Wechat\controllers;

use common\components\Wechat\Wechatpayment;
use common\helpers\CodeGenerator;
use common\models\c2\entity\PromoCode;
use common\models\c2\entity\UnlockPosts;
use common\models\c2\entity\UnlockPostsOrder;
use common\models\c2\entity\VipOrder;
use common\models\c2\statics\PayOrderState;
use common\models\c2\statics\PayType;
use common\rest\models\c2\statics\ResponseDatum;
use service\rest\controllers\AuthController;
use yii\web\HttpException;

/**
 * Default controller for the `wechat` module
 */
class PaymentController extends AuthController
{

    /// https://pay.weixin.qq.com/docs/merchant/sdk-tools/quickstart-php.html
    public function actionVipOrder()
    {
        $user = \Yii::$app->user->identity;

        $promo_code = \Yii::$app->request->post('promo_code', '');

        $order = VipOrder::createOrder($user, PayType::WX_PAYMENT, $promo_code);

        // $client = new Wechatpayment();
        $client = Wechatpayment::getInstance();
        $package = $client->createMiniOrder($user, $order);
        if ($package && isset($package['prepay_id'])) {
            return ResponseDatum::getSuccessDatum([
                'params' => $client->requestPayment($package['prepay_id']),
                'order' => $order
            ]);
        }
        return ResponseDatum::getErrorDatum();
    }
    /// https://pay.weixin.qq.com/docs/merchant/sdk-tools/quickstart-php.html
    public function actionUnlockPostsOrder($posts_id)
    {
        $user = \Yii::$app->user->identity;

        $order = UnlockPostsOrder::createOrder($user, $posts_id, PayType::WX_PAYMENT);

        // $client = new Wechatpayment();
        $client = Wechatpayment::getInstance();
        $package = $client->createMiniOrder($user, $order);
        if ($package && isset($package['prepay_id'])) {
            return ResponseDatum::getSuccessDatum([
                'params' => $client->requestPayment($package['prepay_id']),
                'order' => $order
            ]);
        }
        return ResponseDatum::getErrorDatum();
    }

    public function actionCheckCode() {
        $promo_code = \Yii::$app->request->post('promo_code');

//        \Yii::info($promo_code);
        return ResponseDatum::getSuccessDatum([
            'is_promo_code_active' => isset($promo_code) ? PromoCode::checkCode($promo_code) : false,
        ]);
    }

}
