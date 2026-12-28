<?php

namespace backend\modules\Admin\controllers;

use backend\modules\Admin\components\RbacMutation;
use backend\modules\Admin\components\route\Helper;
use yii\web\BadRequestHttpException;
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
        $request = Yii::$app->request;
        $assignment = new \backend\modules\Admin\model\Assignment($id);
        if ($request->post('items') !== null) {
            $count = $assignment->assign($request->post('items'));
            return ResponseDatum::getSuccessDatum($count, ['msg' => '管理员授权已保存。']);
        }

        $revision = $request->post('revision');
        if (!is_string($revision) || $revision === '') {
            throw new BadRequestHttpException('请先加载当前管理员的授权。');
        }

        $count = RbacMutation::run(static function ($manager) use ($assignment, $request, $revision) {
            return $assignment->replace($manager, $request->post('roles'), $request->post('permissions'), $revision);
        });
        return ResponseDatum::getSuccessDatum($count, ['msg' => '管理员授权已保存。']);
    }

    /**
     * Assign items
     * @param string $id
     * @return array
     */
    public function actionRevoke($id)
    {
        $assignment = new \backend\modules\Admin\model\Assignment($id);
        $count = $assignment->revoke(Yii::$app->request->post('items', []));
        return array_merge($assignment->getItems(), ['success' => $count]);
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
        $manager = Yii::$app->authManager;
        if ($id === null) {
            $roles = array_values(array_map(static function ($role) {
                return ['name' => $role->description ?: $role->name, 'value' => $role->name];
            }, $manager->getRoles()));
            return ResponseDatum::getSuccessDatum(['roles' => $roles]);
        }
        $assignment = new \backend\modules\Admin\model\Assignment($id);
        return ResponseDatum::getSuccessDatum($assignment->details($manager));
    }


    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['access']['allowActions'][] = 'admin/assignment/access';
        return $behaviors;
    }

    protected function verbs()
    {
        return [
            'access' => ['GET'],
            'init-admin' => ['GET'],
            'assign' => ['POST'],
            'revoke' => ['POST'],
        ];
    }

    public function actionAccess()
    {
        $can = static function (string $name): bool {
            return Helper::checkRoute('/admin/' . $name);
        };
        $manage = RbacMutation::canManage();
        return ResponseDatum::getSuccessDatum([
            'admin' => [
                'index' => $can('user/index'), 'view' => $can('user/view'), 'edit' => $can('user/edit'),
                'credentials' => $manage && $can('user/edit'),
                'options' => $can('assignment/init-admin'),
                'assignment' => $manage && $can('assignment/init-admin') && $can('assignment/assign'),
            ],
            'role' => [
                'index' => $can('role/index'), 'view' => $can('role/view'),
                'edit' => $manage && $can('role/edit'), 'delete' => $manage && $can('role/delete'),
            ],
            'permission' => [
                'index' => $can('permission/index'),
                'edit' => $manage && $can('permission/edit'), 'delete' => $manage && $can('permission/delete'),
            ],
        ]);
    }
}
