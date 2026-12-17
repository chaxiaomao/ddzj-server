<?php

namespace backend\modules\Project\controllers;

use common\components\actions\AttachmentUploadAction;
use common\components\actions\TranslationAction;
use common\models\c2\entity\PostsDetail;
use common\models\c2\entity\PostsProgress;
use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use Yii;
use common\models\c2\entity\Project;
use common\models\c2\search\ProjectSearch as ProjectSearch;

use cza\base\components\controllers\backend\ModelController as Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * DefaultController implements the CRUD actions for Project model.
 */
class ProgressController extends AuthController
{
    public $modelClass = 'common\models\c2\entity\PostsProgress';


    /**
     * Lists all Project models.
     * @return mixed
     */
    public function actionIndex($id)
    {
        $model = Project::findOne($id);
        if ($model) {
            $data = $model->getPostsProgress()->asArray()->all();
            return ResponseDatum::getSuccessDatum($data);
        }
        return ResponseDatum::getSuccessDatum([]);
    }

    /**
     * Displays a single Project model.
     * @param integer $id
     * @return mixed
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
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
            if ($model->save()) {
                return ResponseDatum::getSuccessDatum($model);
            } else {
                return ResponseDatum::getErrorDatum($model->errors);
            }
        }

        return ResponseDatum::getSuccessDatum($model);
    }
    
    /**
     * Finds the Project model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return PostsProgress the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = PostsProgress::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }
}
