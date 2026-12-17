<?php

namespace backend\modules\Admin\controllers;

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
        $model = $this->findModel($id);
        // print_r(Yii::$app->request->post());

        if ($model->load(Yii::$app->request->post())) {
            if ($model->save()) {
                return ResponseDatum::getSuccessDatum($model);
                // return $this->redirect(Url::to(['edit', 'id' => $model->name]));
            } else {
                return ResponseDatum::getErrorDatum($model->errors);
                // Yii::$app->session->setFlash($model->getMessageName(), $model->errors);
            }
        }

        return ResponseDatum::getSuccessDatum($model);
        // return (Yii::$app->request->isAjax) ? $this->renderAjax('edit', [ 'model' => $model,]) : $this->render('edit', [ 'model' => $model,]);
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
        $item = \Yii::$app->authManager->getRole($id);
        \Yii::$app->authManager->remove($item);
        // Configs::authManager()->remove(Configs::authManager()->getPermission($id));
        Helper::invalidate();

        return ResponseDatum::getSuccessDatum();
    }

    public function actionMultipleDelete($id = null)
    {
        $ids = explode(',', Yii::$app->request->post('ids', []));
        foreach ($ids as $id) {
            $item = \Yii::$app->authManager->getRole($id);
            \Yii::$app->authManager->remove($item);
        }
        Helper::invalidate();
        return ResponseDatum::getSuccessDatum();
    }

    public function actionAssigment($id)
    {
        $model = $this->findModel($id);
        if (empty($model)) {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
        $items = Yii::$app->getRequest()->post('items', []);
        $success = $model->addChildren($items);
        return ResponseDatum::getSuccessDatum($success);
    }

}
