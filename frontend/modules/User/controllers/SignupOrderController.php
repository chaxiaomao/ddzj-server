<?php

namespace frontend\modules\User\controllers;

use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use frontend\models\SignupProfile;
use frontend\models\SignupAttendance;
use frontend\models\c2\entity\SignupOrder;
use Yii;
use yii\web\ConflictHttpException;
use yii\web\NotFoundHttpException;

/** Codex：只允许当前用户访问自己的报名表单、订单和资料。 */
class SignupOrderController extends AuthController
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        // 本模块使用 Bearer 身份和订单归属校验。
        unset($behaviors['access']);
        return $behaviors;
    }

    public function beforeAction($action)
    {
        Yii::$app->user->enableSession = false;
        return parent::beforeAction($action);
    }

    protected function verbs()
    {
        return ['index' => ['GET'], 'view' => ['GET'], 'profile' => ['GET'], 'account' => ['GET'],
            'quote' => ['POST'], 'create' => ['POST'], 'pay' => ['POST'], 'refresh' => ['POST'],
            'complete' => ['POST'], 'phone' => ['POST'], 'avatar' => ['POST'], 'notify-late' => ['POST']];
    }

    public function actionQuote()
    {
        return ResponseDatum::getSuccessDatum(SignupOrder::quote(Yii::$app->user->identity, Yii::$app->request->bodyParams));
    }

    public function actionCreate()
    {
        $order = SignupOrder::createFor(Yii::$app->user->identity, Yii::$app->request->bodyParams);
        return ResponseDatum::getSuccessDatum($order->presentation());
    }

    public function actionIndex()
    {
        $pagination = new \yii\data\Pagination(['pageSize' => 20, 'validatePage' => false]);
        $user = Yii::$app->user->identity;
        $orders = SignupOrder::find()->where(['user_id' => $user->id])->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC])
            ->offset($pagination->offset)->limit($pagination->pageSize + 1)->all();
        return ResponseDatum::getSuccessDatum([
            'orders' => array_map(static function (SignupOrder $order) use ($user) { return $order->presentation(false, $user); }, array_slice($orders, 0, $pagination->pageSize)),
            'hasMore' => count($orders) > $pagination->pageSize,
        ]);
    }

    public function actionView($id)
    {
        $order = $this->owned($id);
        $includeProgress = Yii::$app->request->get('progress') === '1';
        if ($includeProgress) {
            Yii::$app->response->headers->set('Cache-Control', 'no-store');
        }
        return ResponseDatum::getSuccessDatum($order->presentation($includeProgress));
    }

    public function actionNotifyLate()
    {
        $request = Yii::$app->request;
        return ResponseDatum::getSuccessDatum(SignupAttendance::notifyLate(
            $this->paid($request->post('id')), Yii::$app->user->identity, $request->post('minutes')
        ));
    }

    public function actionPay()
    {
        $request = Yii::$app->request;
        $channel = $request->post('channel', 'mini-program');
        if (!in_array($channel, ['mini-program', 'official-account', 'browser'], true)) {
            throw new \yii\web\BadRequestHttpException('支付渠道无效');
        }
        return ResponseDatum::getSuccessDatum($this->owned($request->post('id'))->preparePayment(Yii::$app->user->identity, $channel));
    }

    public function actionRefresh()
    {
        $order = $this->owned(Yii::$app->request->post('id'));
        $order->refreshPayment();
        return ResponseDatum::getSuccessDatum($order->presentation());
    }

    /** Codex：返回当前用户的个人资料和实际签到场次。 */
    public function actionAccount()
    {
        Yii::$app->response->headers->set('Cache-Control', 'no-store');
        return ResponseDatum::getSuccessDatum(SignupProfile::account(Yii::$app->user->identity));
    }

    public function actionProfile($id)
    {
        return ResponseDatum::getSuccessDatum(SignupProfile::manifest(Yii::$app->user->identity, $this->paid($id)));
    }

    public function actionPhone()
    {
        $this->paid(Yii::$app->request->post('id'));
        return ResponseDatum::getSuccessDatum(['mobile' => SignupProfile::bindPhone(Yii::$app->user->identity, Yii::$app->request->post('code'))]);
    }

    public function actionAvatar()
    {
        $this->paid(Yii::$app->request->post('id'));
        SignupProfile::saveAvatar(Yii::$app->user->identity, Yii::$app->request->post('base64'));
        return ResponseDatum::getSuccessDatum(['saved' => true]);
    }

    public function actionComplete()
    {
        $order = $this->paid(Yii::$app->request->post('id'));
        SignupProfile::complete(Yii::$app->user->identity, $order, Yii::$app->request->bodyParams);
        return ResponseDatum::getSuccessDatum($order->presentation());
    }

    private function paid($id): SignupOrder
    {
        $order = $this->owned($id);
        if ($order->payment_status !== SignupOrder::PAID) {
            throw new ConflictHttpException('请先完成订单支付');
        }
        return $order;
    }

    private function owned($id): SignupOrder
    {
        $order = is_string($id) ? SignupOrder::findOne(['id' => $id, 'user_id' => Yii::$app->user->id]) : null;
        if (!$order) {
            throw new NotFoundHttpException('未找到该报名订单');
        }
        return $order;
    }
}
