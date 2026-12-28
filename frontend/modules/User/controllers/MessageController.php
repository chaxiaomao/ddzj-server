<?php

namespace frontend\modules\User\controllers;

use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use frontend\models\c2\entity\SignupOrder;
use frontend\models\c2\entity\UserMessage;
use Yii;
use yii\data\Pagination;
use yii\web\NotFoundHttpException;

class MessageController extends AuthController
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        unset($behaviors['access']);
        return $behaviors;
    }

    public function beforeAction($action)
    {
        Yii::$app->user->enableSession = false;
        Yii::$app->response->headers->set('Cache-Control', 'no-store');
        return parent::beforeAction($action);
    }

    protected function verbs()
    {
        return ['index' => ['GET'], 'read' => ['POST']];
    }

    /** Codex：仅返回当前用户的消息，未读数覆盖所有页。 */
    public function actionIndex()
    {
        $page = new Pagination(['pageSize' => 20, 'validatePage' => false]);
        $query = UserMessage::find()->inbox(Yii::$app->user->id);
        $unread = (int) (clone $query)->andWhere(['read_at' => null])->count();
        $messages = $query->orderBy(['updated_at' => SORT_DESC, 'id' => SORT_DESC])
            ->offset($page->offset)->limit($page->pageSize + 1)->all();
        return ResponseDatum::getSuccessDatum([
            'messages' => array_map(static function (UserMessage $message) {
                return $message->presentation();
            }, array_slice($messages, 0, $page->pageSize)),
            'hasMore' => count($messages) > $page->pageSize,
            'unread' => $unread,
        ]);
    }

    public function actionRead()
    {
        $id = Yii::$app->request->post('id');
        $userId = Yii::$app->user->id;
        if (!is_string($id) || !preg_match('/^[1-9][0-9]{0,18}$/D', $id) ||
            !UserMessage::find()->inbox($userId)->andWhere(['id' => $id])->exists()) {
            throw new NotFoundHttpException('未找到该消息');
        }
        UserMessage::updateAll(['read_at' => SignupOrder::beijingTime()->format('Y-m-d H:i:s')],
            ['id' => $id, 'user_id' => $userId, 'status' => 1, 'read_at' => null]);
        return ResponseDatum::getSuccessDatum([
            'unread' => (int) UserMessage::find()->inbox($userId)->andWhere(['read_at' => null])->count(),
        ]);
    }
}
