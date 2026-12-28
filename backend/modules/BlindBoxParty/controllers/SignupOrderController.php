<?php

namespace backend\modules\BlindBoxParty\controllers;

use backend\models\c2\entity\SignupOrder;
use backend\models\c2\search\SignupOrderSearch;
use backend\modules\Admin\components\route\Helper;
use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use Yii;
use yii\web\NotFoundHttpException;

/** Codex：管理端查询报名订单和订单详情。 */
class SignupOrderController extends AuthController
{
    public $modelClass = SignupOrder::class;

    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['access']['allowActions'][] = 'blind-box-party/signup-order/access';
        return $behaviors;
    }

    protected function verbs()
    {
        return [
            'access' => ['GET'],
            'index' => ['GET'],
            'view' => ['GET'],
        ];
    }

    public function actionAccess()
    {
        $permissions = [];
        foreach (['index', 'view'] as $action) {
            $permissions[$action] = Helper::checkRoute('/blind-box-party/signup-order/' . $action);
        }
        return ResponseDatum::getSuccessDatum($permissions);
    }

    public function actionIndex()
    {
        return (new SignupOrderSearch())->search(Yii::$app->request->queryParams);
    }

    public function actionView($id)
    {
        Yii::$app->response->headers->set('Cache-Control', 'no-store');
        return ResponseDatum::getSuccessDatum($this->findOrder($id)->detail());
    }

    private function findOrder($id): SignupOrder
    {
        $order = is_string($id) && $id !== '' && strlen($id) <= 32 ? SignupOrder::findOne(['id' => $id, 'status' => 1]) : null;
        if (!$order) {
            throw new NotFoundHttpException('未找到该报名订单。');
        }
        return $order;
    }
}
