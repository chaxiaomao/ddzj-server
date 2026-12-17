<?php

namespace backend\modules\SearchKeyword\controllers;

use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use Yii;
use common\models\c2\entity\SearchKeyword;
use common\models\c2\search\SearchKeywordSearch;

use cza\base\components\controllers\backend\ModelController as Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * DefaultController implements the CRUD actions for SearchKeyword model.
 */
class DefaultController extends AuthController
{
    public $modelClass = 'common\models\c2\entity\SearchKeyword';

    public function actionAll()
    {
        $data = SearchKeyword::find()->asArray()->all();
        return ResponseDatum::getSuccessDatum($data);
    }
    
    /**
     * Lists all SearchKeyword models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new SearchKeywordSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $dataProvider;

//        return $this->render('index', [
//            'model' => $this->retrieveModel(),
//            'searchModel' => $searchModel,
//            'dataProvider' => $dataProvider,
//        ]);
    }

    /**
     * Displays a single SearchKeyword model.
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
     * create/update a SearchKeyword model.
     * fit to pajax call
     * @return mixed
     */
    public function actionEdit($id = null) 
    {
        $model = $this->retrieveModel($id);

        // $parentOptions = $this->actionParentOptions($id);

        if ($model->load(Yii::$app->request->post())) {
            if ($model->save()) {
                return ResponseDatum::getSuccessDatum($model);
//                Yii::$app->session->setFlash($model->getMessageName(), [Yii::t('app.c2', 'Saved successful.')]);
            } else {
                return ResponseDatum::getErrorDatum($model->errors);
//                Yii::$app->session->setFlash($model->getMessageName(), $model->errors);
            }
        }
        return ResponseDatum::getSuccessDatum($model);
        // return ResponseDatum::getSuccessDatum(['model' => $model, 'options' => $parentOptions]);
//        return (Yii::$app->request->isAjax) ? $this->renderAjax('edit', [ 'model' => $model,]) : $this->render('edit', [ 'model' => $model,]);
    }

    public function actionParentOptions($id = null) {
        $parentOptions = [];
        $model = new SearchKeyword();
        $items = $model->find()->where(['parent_id' => 0])->asArray()->all();
        foreach ($items as $item) {
            if ($id && $item['id'] == $id) {
                continue;
            }
            $parentOptions[$item['name']] = $item['id'];
        }

        return $parentOptions;
    }
    
    /**
     * Finds the SearchKeyword model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return SearchKeyword the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = SearchKeyword::findOne($id)) !== null) {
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
