<?php

namespace service\modules\Posts\controllers;

use common\helpers\CodeGenerator;
use common\models\c2\entity\FeUser;
use common\models\c2\statics\ProjectApplicationState;
use common\models\c2\statics\TaxonomyType;
use common\rest\models\c2\statics\ResponseDatum;
use service\controllers\BaseController;
use service\models\c2\entity\Project;
use service\models\c2\entity\ProjectApplication;
use service\models\c2\search\EngineeringSearch;
use Yii;
use yii\db\Exception;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * Default controller for the `posts` module
 */
class EngineeringController extends BaseController
{
    public function actionDetail($id)
    {
        $this->setAuthUser();
        $id = CodeGenerator::revertPostId($id);
        $model = $this->findModel($id);
        if ($model) $model->updateReadNum();
        $recommend_posts = EngineeringSearch::getLastX(3, TaxonomyType::POSTS_TAG, 'zhongdianxiangmu');
        $project_application = ProjectApplication::find()->where(['posts_id' => $id])->all();
        return ResponseDatum::getSuccessDatum([
            'posts' => $model,
            'recommend_posts' => $recommend_posts,
            'project_application' => $project_application,
        ]);
    }

    public function actionJoin($id)
    {
        $id = CodeGenerator::revertPostId($id);
        $model = $this->findModel($id);

        if (!$model->isStageOpening()) {
            return ResponseDatum::getErrorDatum(null, ['msg' => '项目已结束。']);
        }

        /** @var FeUser $user */
        $user = Yii::$app->user->identity;

        if (!$user->getIsCertificationCompleted()) {
            return ResponseDatum::getErrorDatum(null, ['msg' => '请先完善认证信息，提交机构认证申请，将在1个工作日内完成审核，如有问题请联系0991-3744433']);
        }

        // if (!Yii::$app->user->isVip()) {
        //     return ResponseDatum::getErrorDatum(null, ['msg' => '点击加入中亚采招会员进行参与报名。']);
        // }

        $application = $this->getUserApplicationProject($user->id, $id);

        if ($application->state == ProjectApplicationState::JOINED) {
            return ResponseDatum::getSuccessDatum($application->id, ['msg' => '已报名，我们将在1个工作日内联系您，请您耐心等候工作人员回复。']);
        }

        $application->updateAttributes(['applied_at' => date('Y-m-d H:i:s'), 'state' => ProjectApplicationState::JOINED]);

        return ResponseDatum::getSuccessDatum($application->id, ['msg' => '报名完成，我们将在1个工作日内联系您，请您耐心等候工作人员回复。']);
    }

    public function actionUpload($id)
    {

        $id = CodeGenerator::revertPostId($id);

        // $model = $this->findModel($id);

        $uid = Yii::$app->user->id;

        $application = \common\models\c2\entity\ProjectApplication::findOne(['uid' => $uid, 'posts_id' => $id]);

        if (empty($application)) {
            return ResponseDatum::getErrorDatum(null, ['msg' => '没有找到您的报名记录。']);
        }

        if ($application->state == ProjectApplicationState::UPLOADED) {
            return ResponseDatum::getErrorDatum($application->id, ['msg' => '您已提交过记录，如需更改请联系客服']);
        }

        $application->state = ProjectApplicationState::UPLOADED;

        $application->save();

        return ResponseDatum::getSuccessDatum($application->id, ['msg' => '提交标书完成，请等待开标结果。']);
    }

    public function getUserApplicationProject($uid, $id)
    {
        $application = \common\models\c2\entity\ProjectApplication::findOne(['uid' => $uid, 'posts_id' => $id]);
        if (!$application) {
            $application = new \frontend\models\c2\entity\v1\ProjectApplication();
            $application->application_no = CodeGenerator::getCodeByDate($application);
            $application->uid = $uid;
            $application->posts_id = $id;
            if (!$application->save()) {
                throw new Exception($application->getErrorSummary(false)[0]);
            }
        }
        return $application;
    }

    /**
     * Finds the Banner model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return Project the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Project::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }
}
