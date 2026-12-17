<?php

namespace backend\modules\PostsMeta\controllers;

use common\models\c2\statics\PostsMetaKey;
use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use Yii;
use common\models\c2\entity\PostsMeta;
use common\models\c2\search\PostsMetaSearch;

use cza\base\components\controllers\backend\ModelController as Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * DefaultController implements the CRUD actions for PostsMeta model.
 */
class DefaultController extends AuthController
{
    public $modelClass = 'common\models\c2\entity\PostsMeta';


    public function actionProject($id)
    {
        $data = PostsMeta::getHashMap('meta_key', 'meta_value', ['posts_id' => $id]);
        return ResponseDatum::getSuccessDatum($data);
    }

    /**
     * Lists all PostsMeta models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new PostsMetaSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'model' => $this->retrieveModel(),
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single PostsMeta model.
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
     * create/update a PostsMeta model.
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
     * Finds the PostsMeta model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return PostsMeta the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = PostsMeta::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }
}
