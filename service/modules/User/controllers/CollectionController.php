<?php

namespace service\modules\User\controllers;

use common\components\Wechat\WechatApi;
use common\models\c2\entity\Collection;
use common\models\c2\statics\CollectionType;
use common\rest\models\c2\statics\ResponseDatum;
use cza\base\models\statics\EntityModelStatus;
use service\controllers\BaseController;
use service\models\c2\entity\FeUser;
use service\models\c2\form\WxLoginForm;
use service\models\c2\search\CollectionSearch;
use service\models\c2\search\CompanyCollectionSearch;
use service\models\c2\search\PostsCollectionSearch;
use service\rest\controllers\AuthController;
use Yii;
use yii\web\Controller;
use yii\web\HttpException;

/**
 * Default controller for the `user` module
 */
class CollectionController extends AuthController
{


    public function actionAdd()
    {
        $type = Yii::$app->request->post('type', CollectionType::POSTS);
        $id = Yii::$app->request->post('entity_id');

        $model = Collection::findOne(['type' => $type, 'user_id' => Yii::$app->user->id, 'entity_id' => $id]);

        if (empty($model)) {
            $model = new Collection();
            $model->type = $type;
            $model->user_id = Yii::$app->user->id;
            $model->entity_id = $id;
            if (!$model->save()) {
                return ResponseDatum::getErrorDatum(null, ['msg' => $model->errors]);
            }
        }

        return ResponseDatum::getSuccessDatum($model->id);
    }

    public function actionRemove()
    {
        $id = Yii::$app->request->post('collection_id');
        $model = Collection::findOne($id);
        if ($model && $model->delete()) {
            return ResponseDatum::getSuccessDatum();
        }
        return ResponseDatum::getErrorDatum();
    }

    public function actionSearch($type = CollectionType::POSTS)
    {
        if ($type == CollectionType::COMPANY) {
            $searchModel = new CompanyCollectionSearch();
            $searchModel->type = $type;
        } else {
            $searchModel = new PostsCollectionSearch();
            $searchModel->type = $type;
        }
        $searchModel->user_id = Yii::$app->user->id;

        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $dataProvider;
    }


}
