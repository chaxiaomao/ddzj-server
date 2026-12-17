<?php

namespace backend\modules\Engineering\controllers;

use common\models\c2\entity\PostsDetail;
use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use Yii;
use common\models\c2\entity\Engineering;
use yii\web\NotFoundHttpException;

/**
 * DefaultController implements the CRUD actions for Engineering model.
 */
class DetailController extends AuthController
{
    public $modelClass = 'common\models\c2\entity\PostsDetail';

    
    /**
     * Lists all Engineering models.
     * @return mixed
     */
    public function actionIndex($id)
    {
        $model = Engineering::findOne($id);
        if ($model) {
            $data = $model->getPostsDetails()->asArray()->all();
            return ResponseDatum::getSuccessDatum($data);
        }
        return ResponseDatum::getSuccessDatum([]);
    }

    /**
     * Displays a single Engineering model.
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
     * create/update a Engineering model.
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
     * Finds the Engineering model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return PostsDetail the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = PostsDetail::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }
}
