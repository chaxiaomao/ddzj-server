<?php

namespace backend\modules\FeUser\controllers;

use backend\models\c2\entity\FeUser;
use backend\models\c2\search\FeUserSearch;
use backend\modules\Admin\components\route\Helper;
use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use Yii;
use yii\db\IntegrityException;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;

/**
 * DefaultController implements the CRUD actions for FeUser model.
 */
class DefaultController extends AuthController
{
    public $modelClass = FeUser::class;

    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['access']['allowActions'][] = 'fe-user/default/access';
        return $behaviors;
    }

    protected function verbs()
    {
        return [
            'access' => ['GET'],
            'index' => ['GET'],
            'edit' => ['GET', 'POST'],
        ];
    }

    public function actionAccess()
    {
        return ResponseDatum::getSuccessDatum([
            'index' => Helper::checkRoute('/fe-user/default/index'),
            'edit' => Helper::checkRoute('/fe-user/default/edit'),
        ]);
    }

    public function actionIndex()
    {
        return (new FeUserSearch())->search(Yii::$app->request->queryParams);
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

    /** Codex：读取或更新已有用户，拒绝修改微信绑定及内部凭据。 */
    public function actionEdit($id)
    {
        if (!is_scalar($id) || !preg_match('/^[1-9][0-9]{0,18}$/D', (string) $id)) {
            throw new BadRequestHttpException('无效的用户 ID。');
        }

        $query = FeUser::find()->andWhere(['id' => $id]);
        $request = Yii::$app->request;
        if (!$request->isPost) {
            $model = $this->requireUser($query->select(FeUser::ADMIN_FIELDS)->one());
            return ResponseDatum::getSuccessDatum($model);
        }

        $values = $request->post('FeUser');
        if (!is_array($values) || !$values || array_diff(array_keys($values), FeUser::EDITABLE_FIELDS)) {
            throw new BadRequestHttpException('请提交可维护的用户资料。');
        }

        try {
            return FeUser::getDb()->transaction(function () use ($query, $values) {
                $model = $this->requireUser($query->oneForUpdate());
                if (!$model->saveAdminChanges($values)) {
                    return ResponseDatum::getErrorDatum($model->getErrors(), ['msg' => '用户资料保存失败，请检查表单。']);
                }
                return ResponseDatum::getSuccessDatum($model, ['msg' => '用户资料已保存。']);
            });
        } catch (IntegrityException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1062 || !array_key_exists('username', $values)) {
                throw $exception;
            }
            return ResponseDatum::getErrorDatum(['username' => ['用户名已被使用。']], ['msg' => '用户资料保存失败，请检查表单。']);
        }
    }

    private function requireUser(?FeUser $model): FeUser
    {
        if ($model === null) {
            throw new NotFoundHttpException('用户不存在。');
        }
        return $model;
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


}
