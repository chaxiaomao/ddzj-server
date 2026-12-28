<?php

namespace backend\modules\Admin\controllers;

use backend\modules\Admin\components\RbacMutation;
use backend\modules\Admin\model\AuthItem;
use backend\modules\Admin\components\route\Configs;
use backend\modules\Admin\components\route\Helper;
use backend\modules\Admin\model\Permission;
use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use Yii;
use yii\rbac\Item;
use yii\web\NotFoundHttpException;

/**
 * PermissionController implements the CRUD actions for AuthItem model.
 *
 * @author Misbahul D Munir <misbahuldmunir@gmail.com>
 * @since 1.0
 */
class PermissionController extends AuthController
{


    /**
     * @inheritdoc
     */
    public function labels()
    {
        return[
            'Item' => 'Permission',
            'Items' => 'Permissions',
        ];
    }

    /**
     * @inheritdoc
     */
    public function getType()
    {
        return Item::TYPE_PERMISSION;
    }

    /**
     * Lists all AuthItem models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new Permission();
        $dataProvider = $searchModel->search(Yii::$app->request->getQueryParams());

        return $dataProvider;
        // return $this->render('index', [
        //     'dataProvider' => $dataProvider,
        //     'searchModel' => $searchModel,
        // ]);
    }

    /**
     * @throws \Exception
     */
    public function actionEdit($id = null)
    {
        if (!Yii::$app->request->isPost) {
            $item = $id === null ? null : RbacMutation::item(Yii::$app->authManager, $id, Item::TYPE_PERMISSION);
            return ResponseDatum::getSuccessDatum($item === null ? null : AuthItem::rbacSummary($item));
        }

        $values = Yii::$app->request->post('Permission');
        $item = RbacMutation::run(static function ($manager) use ($id, $values) {
            return AuthItem::saveDefinition($manager, Item::TYPE_PERMISSION, $id, $values);
        });
        return ResponseDatum::getSuccessDatum(AuthItem::rbacSummary($item), ['msg' => '权限已保存。']);
    }

    public function actionRoutes($id)
    {
        $model = $this->findModel($id);
        if (empty($model)) {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
        return $this->render('routes', [
            'dataProvider' => $model->getChildren($id),
            'searchModel' => $model,
        ]);
    }

    public function actionAssignItem($id)
    {
        $model = $this->findModel($id);
        if (empty($model)) {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
        $items = Yii::$app->getRequest()->post('items', []);
        Yii::$app->getResponse()->format = 'json';
        $success = $model->addChildren($items);
        return array_merge($model->getItems($id), ['success' => $success]);
    }

    /**
     * @throws \Exception
     */
    public function actionEditRoute($id = null)
    {
        $model = new Permission();
        $model->parent = $id;

        if ($model->load(Yii::$app->request->post())) {
            if ($model->addRoute()) {
                Yii::$app->session->setFlash($model->getMessageName(), [Yii::t('app.c2', 'Saved successful.')]);
            } else {
                Yii::$app->session->setFlash($model->getMessageName(), $model->errors);
            }
        }

        return (Yii::$app->request->isAjax) ? $this->renderAjax('route_form', [ 'model' => $model,]) : $this->render('route_form', [ 'model' => $model,]);
    }

    public function actionEditItems($id)
    {
        $model = $this->findModel($id);
        if (empty($model)) {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
        return $this->render('_edit_items', ['model' => $model]);
    }

    public function actionCreateRoute($id)
    {
        $model = $this->findModel($id);
        if (empty($model)) {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
        Yii::$app->getResponse()->format = 'json';
        $routes = Yii::$app->getRequest()->post('route', '');
        $routes = preg_split('/\s*,\s*/', trim((string)$routes), -1, PREG_SPLIT_NO_EMPTY);
        $route = new Route();
        $route->addNew($routes);
        return $model->getItems($id);
    }

    public function actionRefreshRoute($id)
    {
        $model = $this->findModel($id);
        if (empty($model)) {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
        Yii::$app->getResponse()->format = 'json';
        return $model->getItems($id);
    }

    public function actionAssignRoute($id)
    {
        $model = $this->findModel($id);
        if (empty($model)) {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
        $items = Yii::$app->getRequest()->post('items', []);
        Yii::$app->getResponse()->format = 'json';
        $success = $model->addChildren($items);
        return array_merge($model->getItems($id), ['success' => $success]);
    }

    public function actionRemoveRoute($id)
    {
        $model = $this->findModel($id);
        if (empty($model)) {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
        $items = Yii::$app->getRequest()->post('items', []);
        Yii::$app->getResponse()->format = 'json';
        $success = $model->removeChildren($items);
        return array_merge($model->getItems($id), ['success' => $success]);
    }

    public function findModel($id = null)
    {
        $model = Permission::findOne($id);
        if (empty($model)) {
            $model = new Permission();
        }
        return $model;
    }

    /**
     * Deletes an existing AuthItem model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param  string $id
     * @return mixed
     */
    public function actionDelete($id)
    {
        RbacMutation::run(static function ($manager) use ($id) {
            RbacMutation::delete($manager, $id, Item::TYPE_PERMISSION);
        });
        return ResponseDatum::getSuccessDatum(null, ['msg' => '权限已删除。']);
    }

    public function actionMultipleDelete($id = null)
    {
        $input = Yii::$app->request->post('ids', '');
        $names = RbacMutation::names(is_string($input) ? explode(',', $input) : $input);
        RbacMutation::run(static function ($manager) use ($names) {
            foreach ($names as $name) {
                RbacMutation::delete($manager, $name, Item::TYPE_PERMISSION);
            }
        });
        return ResponseDatum::getSuccessDatum();
    }


    protected function verbs()
    {
        return [
            'index' => ['GET', 'HEAD'],
            'edit' => ['GET', 'POST'],
            'delete' => ['POST'],
            'multiple-delete' => ['POST'],
            'assign-item' => ['POST'],
            'edit-route' => ['GET', 'POST'],
            'create-route' => ['POST'],
            'assign-route' => ['POST'],
            'remove-route' => ['POST'],
        ];
    }
}
