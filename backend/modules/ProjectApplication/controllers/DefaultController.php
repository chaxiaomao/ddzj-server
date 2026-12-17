<?php

namespace backend\modules\ProjectApplication\controllers;

use backend\models\c2\entity\Project;
use common\rest\models\c2\statics\ResponseDatum;
use Yii;
use common\models\c2\entity\ProjectApplication;
use common\models\c2\search\ProjectApplicationSearch;
use yii\web\Controller;
use common\rest\controllers\AuthController;
use yii\web\NotFoundHttpException;

/**
 * Default controller for the `project-application` module
 */
class DefaultController extends AuthController
{
    public $modelClass = 'common\models\c2\entity\ProjectApplication';

    public function actionIndex()
    {
        $searchModel = new ProjectApplicationSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        return $dataProvider;
    }

    /**
     * create/update a Project model.
     * fit to pajax call
     * @return mixed
     */
    public function actionEdit($id = null)
    {
        $model = $this->retrieveModel($id);
        if ($model->load(Yii::$app->request->post())) {
            if ($model->validate() && $model->save()) {
                return ResponseDatum::getSuccessDatum($model);
            } else {
                return ResponseDatum::getErrorDatum($model->errors, ['msg' => $model->errors]);
            }
        }

        return ResponseDatum::getSuccessDatum($model);
    }

    public function actionView($id)
    {
        $model = $this->retrieveModel($id);
        return ResponseDatum::getSuccessDatum(['files' => $model->getDownloadFiles()]);
    }

    /**
     * Finds the Project model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return ProjectApplication the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = ProjectApplication::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }
}
