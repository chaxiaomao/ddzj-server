<?php

namespace backend\modules\Promo\modules\Code\controllers;

use common\components\phpqrcode\QrcodeHelper;
use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use Yii;
use backend\models\c2\entity\PromoCode;
use common\models\c2\search\PromoCodeSearch;

use cza\base\components\controllers\backend\ModelController as Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * DefaultController implements the CRUD actions for PromoCode model.
 */
class DefaultController extends AuthController
{
    public $modelClass = 'backend\models\c2\entity\PromoCode';
    
    /**
     * Lists all PromoCode models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new PromoCodeSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $dataProvider;
    }

    /**
     * Displays a single PromoCode model.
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
     * create/update a PromoCode model.
     * fit to pajax call
     * @return mixed
     */
    public function actionEdit($id = null) 
    {
        $model = $this->retrieveModel($id);

        if ($model->isNewRecord) {
            $model->loadDefaultValues();
            $model->setScenario(\common\models\c2\entity\PromoCode::SCENARIO_CREATE);
        }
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
     * Finds the PromoCode model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return PromoCode the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = PromoCode::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }

    public function actionInviteUrl($code)
    {
        $original = YZJS_URL . '/user/signup?promo_code=' . $code;
        $chl = urlencode($original);

        $qrcodeHelper = QrcodeHelper::getInstance();
        $qrcode_url = $qrcodeHelper->getTempCodeUrl($chl);

        // $qrcode_url = "https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl=$chl&choe=UTF-8";
        return ResponseDatum::getSuccessDatum(['qrcode_url' => $qrcode_url, 'promo_url' => $original]);
    }

    /**
     * @throws NotFoundHttpException
     */
    public function actionConfirm($id)
    {
        if ($this->findModel($id)->confirm()) {
            return ResponseDatum::getSuccessDatum(null, ['message' => Yii::t('cza', 'Operation completed successfully!')]);
        } else {
            return  ResponseDatum::getErrorDatum(null, ['message' => Yii::t('cza', 'Error: operation can not finish!!')]);
        }
    }

}
