<?php

namespace backend\modules\BlindBoxParty\controllers;

use backend\models\c2\entity\BlindBoxParty;
use backend\models\c2\search\BlindBoxPartySearch;
use backend\modules\Admin\components\route\Helper;
use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use cza\base\models\statics\EntityModelStatus;
use Yii;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;

/** Codex：组局管理接口，编辑与删除对同一组局串行执行。 */
class DefaultController extends AuthController
{
    public $modelClass = BlindBoxParty::class;

    public function behaviors()
    {
        $behaviors = parent::behaviors();
        // 登录用户可读取自己的操作权限，数据接口仍由 RBAC 校验。
        $behaviors['access']['allowActions'][] = 'blind-box-party/default/access';
        return $behaviors;
    }

    protected function verbs()
    {
        return [
            'access' => ['GET'],
            'index' => ['GET'],
            'edit' => ['GET', 'POST'],
            'delete' => ['POST'],
        ];
    }

    public function actionAccess()
    {
        $permissions = [];
        foreach (['index', 'edit', 'delete'] as $action) {
            $permissions[$action] = Helper::checkRoute('/blind-box-party/default/' . $action);
        }
        foreach (['preview', 'execute', 'detail', 'save', 'remove', 'create-table'] as $action) {
            $permissions['match_' . str_replace('-', '_', $action)] = Helper::checkRoute('/blind-box-party/match/' . $action);
        }
        return ResponseDatum::getSuccessDatum($permissions);
    }

    public function actionIndex()
    {
        return (new BlindBoxPartySearch())->search(Yii::$app->request->queryParams);
    }

    public function actionEdit($id = null)
    {
        $request = Yii::$app->request;
        if (!$request->isPost) {
            $model = $id === null ? $this->newModel() : BlindBoxParty::available()->andWhere(['id' => $id])->one();
            $model = $this->requireModel($model);
            $model->how_to_html = $model->editorHtml();
            return ResponseDatum::getSuccessDatum($model);
        }

        $values = $request->post('BlindBoxParty');
        if (!is_array($values) || !$values) {
            throw new BadRequestHttpException('请提交组局表单。');
        }
        return BlindBoxParty::getDb()->transaction(function () use ($id, $values) {
            $model = $id === null ? $this->newModel() : $this->lockAvailableModel($id);
            if (!$model->applyEdit($values) || !$model->save(false)) {
                return ResponseDatum::getErrorDatum($model->getErrors(), ['msg' => '组局保存失败，请检查表单。']);
            }
            return ResponseDatum::getSuccessDatum($model);
        });
    }

    public function actionDelete($id)
    {
        return BlindBoxParty::getDb()->transaction(function () use ($id) {
            $model = $this->lockAvailableModel($id);
            $model->status = EntityModelStatus::STATUS_INACTIVE;
            if (!$model->save(false, ['status', 'updated_at'])) {
                return ResponseDatum::getErrorDatum(null, ['msg' => '组局删除失败。']);
            }
            return ResponseDatum::getSuccessDatum(['id' => $model->id]);
        });
    }

    private function newModel()
    {
        $model = (new BlindBoxParty())->loadDefaultValues();
        $model->duration_note = '预计 2–3 小时';
        return $model;
    }

    private function lockAvailableModel($id)
    {
        return $this->requireModel(BlindBoxParty::available()->andWhere(['id' => $id])->oneForUpdate());
    }

    private function requireModel($model)
    {
        if ($model === null) {
            throw new NotFoundHttpException('组局不存在或已删除。');
        }
        return $model;
    }
}
