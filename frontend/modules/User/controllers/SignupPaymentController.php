<?php

namespace frontend\modules\User\controllers;

use common\components\Wechat\SignupPayment;
use common\models\c2\entity\C2Log;
use frontend\models\c2\entity\SignupOrder;
use Yii;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\Response;

/** Codex：验签并处理微信支付 V2 XML 通知。 */
class SignupPaymentController extends Controller
{
    public $enableCsrfValidation = false;

    public function behaviors()
    {
        return [['class' => VerbFilter::class, 'actions' => ['notify' => ['POST']]]];
    }

    public function actionNotify()
    {
        $response = Yii::$app->response;
        $response->format = Response::FORMAT_RAW;
        $response->headers->set('Content-Type', 'text/xml; charset=utf-8');
        try {
            $body = Yii::$app->request->rawBody;
            $gateway = SignupPayment::forNotification($body);
            $result = $gateway->notification($body);
            $id = $result['out_trade_no'] ?? '';
            $order = $id !== '' ? SignupOrder::findOne($id) : null;
            if (!$order) {
                throw new \yii\web\NotFoundHttpException('订单不存在');
            }
            $order->confirmWechat($gateway, $result);
            return SignupPayment::acknowledgement(true);
        } catch (\Throwable $error) {
            $code = $error instanceof \yii\web\HttpException ? $error->statusCode : 500;
            C2Log::recordError('signup.payment', '微信支付 V2 通知处理失败 #' . $code);
            return SignupPayment::acknowledgement(false);
        }
    }
}
