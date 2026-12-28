<?php

namespace backend\modules\Admin\controllers;

use backend\modules\Admin\components\RbacMutation;
use backend\modules\Admin\model\AuthItem;
use yii\web\BadRequestHttpException;
use backend\modules\Admin\components\route\Helper;
use backend\modules\Admin\model\Role;
use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use Yii;
use yii\helpers\Url;
use yii\rbac\Item;
use yii\web\NotFoundHttpException;

/**
 * RoleController implements the CRUD actions for AuthItem model.
 *
 * @author Misbahul D Munir <misbahuldmunir@gmail.com>
 * @since 1.0
 */
class RoleController extends AuthController
{
    /**
     * @inheritdoc
     */
    public function labels()
    {
        return[
            'Item' => 'Role',
            'Items' => 'Roles',
        ];
    }

    /**
     * @inheritdoc
     */
    public function getType()
    {
        return Item::TYPE_ROLE;
    }

    /**
     * Lists all AuthItem models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new Role();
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
        $manager = Yii::$app->authManager;
        if (!Yii::$app->request->isPost) {
            $role = $id === null ? null : RbacMutation::item($manager, $id, Item::TYPE_ROLE);
            return ResponseDatum::getSuccessDatum(Role::editOptions($manager, $role));
        }

        $request = Yii::$app->request;
        $data = RbacMutation::run(static function ($manager) use ($request, $id) {
            $values = $request->post('Role');
            $role = AuthItem::saveDefinition($manager, Item::TYPE_ROLE, $id, $values);
            if (array_key_exists('children', $values)) {
                $revision = $values['revision'] ?? null;
                if (!is_string($revision) || $revision === '') {
                    throw new BadRequestHttpException('请先加载当前角色的继承关系。');
                }
                Role::replaceChildren($manager, $role, $values['children'], $revision);
            }
            return Role::editOptions($manager, $role);
        });
        return ResponseDatum::getSuccessDatum($data, ['msg' => '角色已保存。']);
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
        $model = Role::findOne($id);
        if (empty($model)) {
            $model = new Role();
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
            RbacMutation::delete($manager, $id, Item::TYPE_ROLE);
        });
        return ResponseDatum::getSuccessDatum(null, ['msg' => '角色已删除。']);
    }

    public function actionMultipleDelete($id = null)
    {
        $input = Yii::$app->request->post('ids', '');
        $names = RbacMutation::names(is_string($input) ? explode(',', $input) : $input);
        RbacMutation::run(static function ($manager) use ($names) {
            foreach ($names as $name) {
                RbacMutation::delete($manager, $name, Item::TYPE_ROLE);
            }
        });
        return ResponseDatum::getSuccessDatum();
    }

    public function actionAssigment($id)
    {
        $items = Yii::$app->request->post('items', []);
        $count = RbacMutation::run(static function ($manager) use ($id, $items) {
            return Role::replaceChildren($manager, RbacMutation::item($manager, $id, Item::TYPE_ROLE), $items);
        });
        return ResponseDatum::getSuccessDatum($count);
    }


    protected function verbs()
    {
        return [
            'index' => ['GET', 'HEAD'],
            'view' => ['GET', 'HEAD'],
            'edit' => ['GET', 'POST'],
            'delete' => ['POST'],
            'multiple-delete' => ['POST'],
            'assigment' => ['POST'],
            'create-route' => ['POST'],
            'assign-route' => ['POST'],
            'remove-route' => ['POST'],
        ];
    }

    public function actionView($id)
    {
        $manager = Yii::$app->authManager;
        $role = RbacMutation::item($manager, $id, Item::TYPE_ROLE);
        return ResponseDatum::getSuccessDatum([
            'item' => AuthItem::rbacSummary($role),
            'children' => array_values(array_map([AuthItem::class, 'rbacSummary'], $manager->getChildren($role->name))),
        ]);
    }
}
