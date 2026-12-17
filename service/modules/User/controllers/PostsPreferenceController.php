<?php

namespace service\modules\User\controllers;

use common\rest\models\c2\statics\ResponseDatum;
use service\models\c2\entity\UserPostsPreference;
use service\models\c2\search\UserPostsPreferenceSearch;
use Yii;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Default controller for the `user` module
 */
class PostsPreferenceController extends \service\controllers\BaseController
{
    public $modelClass = 'service\models\c2\entity\UserPostsPreference';

    public function actionSearch($is_all = '')
    {
        $this->setAuthUser();
        $searchModel = new UserPostsPreferenceSearch();
        $searchModel->uid = !Yii::$app->user->isGuest ? Yii::$app->user->id : 0;
        $searchModel->is_all = $is_all;

        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $dataProvider;
    }


    public function actionEdit($id = null)
    {
        $this->setAuthUser();
        $model = $this->retrieveModel($id);
        if ($model->load(Yii::$app->request->post())) {
            if ($model->save()) {
                return ResponseDatum::getSuccessDatum($model);
            } else {
                return ResponseDatum::getErrorDatum(null, ['msg' => $model->errors]);
            }
        }

        return ResponseDatum::getSuccessDatum($model);
    }

    /**
     * Finds the Banner model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return UserPostsPreference the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = UserPostsPreference::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }

    public function actionDelete($id)
    {
        if ($this->findModel($id)->delete()) {
            return ResponseDatum::getSuccessDatum(null, ['message' => Yii::t('cza', 'Operation completed successfully!')]);
        } else {
            return  ResponseDatum::getErrorDatum(null, ['message' => Yii::t('cza', 'Error: operation can not finish!!')]);
        }
    }

}
