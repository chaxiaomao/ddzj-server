<?php

namespace backend\modules\Admin\controllers;

use backend\modules\Admin\model\BeUser;
use backend\modules\Admin\model\Permission;
use backend\modules\Admin\model\Role;
use common\models\c2\entity\PartnerBelongs;
use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use Yii;
use mdm\admin\models\Assignment;
use mdm\admin\models\searchs\Assignment as AssignmentSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * AssignmentController implements the CRUD actions for Assignment model.
 *
 * @author Misbahul D Munir <misbahuldmunir@gmail.com>
 * @since 1.0
 */
class AssignmentController extends AuthController
{
    public $userClassName;
    public $idField = 'id';
    public $usernameField = 'username';
    public $fullnameField;
    public $searchClass;
    public $extraColumns = [];

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();
        if ($this->userClassName === null) {
            $this->userClassName = Yii::$app->getUser()->identityClass;
            $this->userClassName = $this->userClassName ?: 'mdm\admin\models\User';
        }
    }

    /**
     * @inheritdoc
     */
    // public function behaviors()
    // {
    //     return [
    //         'verbs' => [
    //             'class' => VerbFilter::className(),
    //             'actions' => [
    //                 'assign' => ['post'],
    //                 'revoke' => ['post'],
    //             ],
    //         ],
    //     ];
    // }

    /**
     * Lists all Assignment models.
     * @return mixed
     */
    public function actionIndex()
    {

        if ($this->searchClass === null) {
            $searchModel = new AssignmentSearch;
            $dataProvider = $searchModel->search(Yii::$app->getRequest()->getQueryParams(), $this->userClassName, $this->usernameField);
        } else {
            $class = $this->searchClass;
            $searchModel = new $class;
            $dataProvider = $searchModel->search(Yii::$app->getRequest()->getQueryParams());
        }

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'searchModel' => $searchModel,
            'idField' => $this->idField,
            'usernameField' => $this->usernameField,
            'extraColumns' => $this->extraColumns,
        ]);
    }

    /**
     * Displays a single Assignment model.
     * @param integer $id
     * @return mixed
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);

        return $this->render('view', [
            'model' => $model,
            'idField' => $this->idField,
            'usernameField' => $this->usernameField,
            'fullnameField' => $this->fullnameField,
        ]);
    }

    /**
     * Assign items
     * @param string $id
     * @return array
     */
    public function actionAssign($id)
    {
        $items = Yii::$app->getRequest()->post('items', []);
        $partner_id = Yii::$app->getRequest()->post('partner_id', 0);
        $model = new \backend\modules\Admin\model\Assignment($id);
        $success = $model->assign($items);

        if ($partner_id) {
            PartnerBelongs::attachBelongsData($partner_id, BeUser::className(), $id, true);
        }
        // Yii::$app->getResponse()->format = 'json';
        // return array_merge($model->getItems(), ['success' => $success]);
        return ResponseDatum::getSuccessDatum($success);
    }

    /**
     * Assign items
     * @param string $id
     * @return array
     */
    public function actionRevoke($id)
    {
        $items = Yii::$app->getRequest()->post('items', []);
        $model = new Assignment($id);
        $success = $model->revoke($items);
        Yii::$app->getResponse()->format = 'json';
        return array_merge($model->getItems(), ['success' => $success]);
    }

    /**
     * Finds the Assignment model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return Assignment the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        $class = $this->userClassName;
        if (($user = $class::findIdentity($id)) !== null) {
            return new Assignment($id, $user);
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }

    public function actionRoleOptions($id = null)
    {
        $searchModel = new Permission();
        $dataProvider = $searchModel->search(Yii::$app->request->getQueryParams());

        $options = [];
        $children = [];

        foreach ($dataProvider->getModels() as $model) {
            $key = $model->name;
            $key .= !empty($model->description) ? "($model->description)" : '';
            $options[$key] = $model->name;
        }

        if ($id) {
            $items = Yii::$app->authManager->getChildren($id);
            foreach ($items as $item) {
                $key = $item->name;
                $key .= !empty($item->description) ? "($item->description)" : '';
                $children[$key] = $item->name;
            }
        }

        return ResponseDatum::getSuccessDatum([
            'options' => $options,
            'children' => $children
        ]);
    }

    public function actionInitRole($id = null)
    {
        $searchModel = new Permission();
        $dataProvider = $searchModel->search(Yii::$app->request->getQueryParams());

        $options = [];
        $children = [];

        foreach ($dataProvider->getModels() as $model) {
            $key = $model->name;
            $key .= !empty($model->description) ? "($model->description)" : '';
            $options[] = ['name' => $key, 'value' => $model->name];
        }

        if ($id) {
            $items = Yii::$app->authManager->getChildren($id);
            foreach ($items as $item) {
                $children[] = $item->name;
            }
        }

        return ResponseDatum::getSuccessDatum([
            'options' => $options,
            'children' => $children
        ]);
    }

    public function actionUserOptions($id = null)
    {
        $assignmentRoles = [];
        $assignmentPermissions = [];

        $roles = [];
        $permissions = [];

        foreach (Yii::$app->authManager->getPermissions() as $item) {
            // $key = $item->name;
            // $key .= !empty($item->description) ? "($item->description)" : '';
            $key = "$item->description($item->name)";
            $permissions[$key] = $item->name;
        }

        foreach (Yii::$app->authManager->getRoles() as $item) {
            $roles[$item->name] = $item->name;
        }

        if ($id) {
            $items = Yii::$app->authManager->getRolesByUser($id);
            foreach ($items as $item) {
                $assignmentRoles[$item->name] = $item->name;
            }
            $items = Yii::$app->authManager->getPermissionsByUser($id);
            foreach ($items as $item) {
                // $key = $item->name;
                // $key .= !empty($item->description) ? "($item->description)" : '';
                $key = "$item->description($item->name)";
                $assignmentPermissions[$key] = $item->name;
            }
        }

        return ResponseDatum::getSuccessDatum([
            'roles' => $roles,
            'permissions' => $permissions,
            'assignmentPermissions' => $assignmentPermissions,
            'assignmentRoles' => $assignmentRoles,
        ]);
    }

    public function actionInitAdmin($id = null)
    {
        $assignmentRoles = [];
        $assignmentPermissions = [];

        $roles = [];
        $permissions = [];

        foreach (Yii::$app->authManager->getPermissions() as $item) {
            $key = "$item->description($item->name)";
            $permissions[] = ['name' => $key, 'value' => $item->name];
        }

        foreach (Yii::$app->authManager->getRoles() as $item) {
            $roles[] = ['name' => $item->name, 'value' => $item->name];
        }

        if ($id) {
            $items = Yii::$app->authManager->getRolesByUser($id);
            foreach ($items as $item) {
                $assignmentRoles[] = $item->name;
            }
            $items = Yii::$app->authManager->getPermissionsByUser($id);
            foreach ($items as $item) {
                $assignmentPermissions[] = $item->name;
            }
        }

        return ResponseDatum::getSuccessDatum([
            'roles' => $roles,
            'permissions' => $permissions,
            'assigned_permissions' => $assignmentPermissions,
            'assigned_roles' => $assignmentRoles,
        ]);
    }

}
