<?php

namespace backend\modules\FeUser\controllers;

use backend\models\c2\entity\FeUser;
use common\models\c2\statics\FeUserType;
use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use Yii;
use common\models\c2\search\FeUserSearch;

use cza\base\components\controllers\backend\ModelController as Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * DefaultController implements the CRUD actions for FeUser model.
 */
class DefaultController extends AuthController
{
    public $modelClass = 'backend\models\c2\entity\FeUser';

    /**
     * Lists all FeUser models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new FeUserSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        return $dataProvider;
        //        return $this->render('index', [
        //            'model' => $this->retrieveModel(),
        //            'searchModel' => $searchModel,
        //            'dataProvider' => $dataProvider,
        //        ]);
    }

    /**
     * Displays a single FeUser model.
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
     * create/update a FeUser model.
     * fit to pajax call
     * @return mixed
     */
    public function actionEdit($id = null)
    {
        $model = $this->retrieveModel($id);
        $model->loadDefaultValues();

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
     * Finds the FeUser model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return FeUser the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = \backend\models\c2\entity\FeUser::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }

    public function actionPromoters()
    {
        // $model = FeUser::getHashMap('id', 'username', ['type' => FeUserType::TYPE_PROMOTER]);

        $query = FeUser::find();
        $partner_id = Yii::$app->user->getPartnerId();
        if ($partner_id) {
            $query->joinWith([
                'partnerBelongs' => function (\yii\db\ActiveQuery $q) use ($partner_id) {
                    $q->andFilterWhere(['partner_id' => $partner_id]);
                    $q->andFilterWhere(['entity_class' => \common\models\c2\entity\FeUser::className()]);
                }
            ]);
        }
        $models = $query
            ->where(['type' => FeUserType::TYPE_PROMOTER])
            ->asArray()
            ->all();

        $data = [];
        foreach ($models as $k => $item) {
            $data[] = ['label' => $item['username'], 'value' => $item['id']];
        }

        return ResponseDatum::getSuccessDatum($data);
    }

}
