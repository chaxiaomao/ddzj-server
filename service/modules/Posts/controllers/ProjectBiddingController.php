<?php

namespace service\modules\Posts\controllers;

use common\helpers\CodeGenerator;
use common\models\c2\entity\Company;
use common\models\c2\entity\ProjectBidding;
use common\rest\models\c2\statics\ResponseDatum;
use service\rest\controllers\AuthController;
use Yii;
use yii\web\NotFoundHttpException;

class ProjectBiddingController extends AuthController
{

    public function actionUpload($id)
    {
        $user = Yii::$app->user->identity;

        /// todo 检查有无提交准备资料
        $application = \common\models\c2\entity\ProjectApplication::findOne(['uid' => $user->id, 'posts_id' => $id]);

        if (empty($application)) {
            return ResponseDatum::getErrorDatum($application->id, ['msg' => '没有找到您的报名记录。']);
        }

        $model = ProjectBidding::findOne(['uid' => $user->id, 'posts_id' => $id]);

        if ($model) {
            return ResponseDatum::getErrorDatum(null, ['msg' => Yii::t('app.c2', 'You have a bidding record.')]);
        }

        $company = Company::findOne(['user_id' => $user->id]);

        $model = new ProjectBidding();
        $model->uid = $user->id;
        $model->posts_id = $id;
        $model->company_id = $company ? $company->id : 0;
        $model->bidding_no = CodeGenerator::getCodeByDate($model);

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return ResponseDatum::getSuccessDatum($model->id);
        }

        return ResponseDatum::getErrorDatum(null, ['msg' => $model->getErrors()]);
    }

    /**
     * Finds the Banner model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return ProjectBidding the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = ProjectBidding::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }

}