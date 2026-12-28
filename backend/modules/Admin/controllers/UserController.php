<?php

namespace backend\modules\Admin\controllers;

use backend\modules\Admin\components\RbacMutation;
use backend\modules\Admin\model\Assignment;
use backend\modules\Admin\model\BeUser;
use backend\modules\Admin\model\LoginForm;
use common\rest\models\c2\statics\ResponseDatum;
use cza\base\components\controllers\backend\ModelController;
use cza\base\models\statics\EntityModelStatus;
use backend\modules\Admin\model\BeUserSearch as UserSearch;
use Yii;
use yii\base\InvalidParamException;
use yii\base\UserException;
use yii\filters\VerbFilter;
use yii\mail\BaseMailer;
use yii\rbac\Item;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * User controller
 */
class UserController extends \common\rest\controllers\AuthController
// class UserController extends ModelController
{
    private $_oldMailPath;

    public $modelClass = 'backend\modules\Admin\model\BeUser';

    protected function verbs()
    {
        return [
            'index' => ['GET', 'HEAD', 'POST'],
            'view' => ['GET', 'HEAD', 'POST'],
            'edit' => ['GET', 'POST'],
            'assign' => ['POST'],
            'revoke' => ['POST'],
            'create' => ['POST'],
            'logout' => ['POST'],
            'activate' => ['POST'],
            'update' => ['POST', 'PUT', 'PATCH'],
            'delete' => ['POST', 'DELETE'],
        ];
    }

    // /**
    //  * @inheritdoc
    //  */
    // public function beforeAction($action)
    // {
    //     if (parent::beforeAction($action)) {
    //         if (Yii::$app->has('mailer') && ($mailer = Yii::$app->getMailer()) instanceof BaseMailer) {
    //             /* @var $mailer BaseMailer */
    //             $this->_oldMailPath = $mailer->getViewPath();
    //             $mailer->setViewPath('@mdm/admin/mail');
    //         }
    //         return true;
    //     }
    //     return false;
    // }
    //
    // /**
    //  * @inheritdoc
    //  */
    // public function afterAction($action, $result)
    // {
    //     if ($this->_oldMailPath !== null) {
    //         Yii::$app->getMailer()->setViewPath($this->_oldMailPath);
    //     }
    //     return parent::afterAction($action, $result);
    // }

    /**
     * Lists all User models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new UserSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        return $dataProvider;
        // return ResponseDatum::getSuccessDatum($dataProvider->getModels());
        // return $this->render('index', [
        //     'searchModel' => $searchModel,
        //     'dataProvider' => $dataProvider,
        // ]);
    }

    /**
     * create/update a Product model.
     * fit to pajax call
     * @return mixed
     */
    public function actionEdit($id = null)
    {
        $assignment = new Assignment($id);
        if (!Yii::$app->request->isPost) {
            return ResponseDatum::getSuccessDatum($assignment->requireUser()->adminFields());
        }

        $values = Yii::$app->request->post('BeUser');
        if (!is_array($values) || array_diff(array_keys($values), ['username', 'email', 'password', 'status'])) {
            throw new BadRequestHttpException('请提交可编辑的管理员资料。');
        }

        $save = static function () use ($assignment, $values) {
            $model = $assignment->requireUser();
            if (!$model->saveAdminProfile($values)) {
                return ResponseDatum::getErrorDatum($model->getErrors(), ['msg' => '请检查管理员资料。']);
            }

            return ResponseDatum::getSuccessDatum($model->adminFields(), ['msg' => '管理员资料已保存。']);
        };
        if (array_key_exists('password', $values) || array_key_exists('status', $values)) {
            return RbacMutation::run($save);
        }
        return $save();
    }

    /**
     * Displays a single User model.
     * @param integer $id
     * @return mixed
     */
    public function actionView($id)
    {
        return ResponseDatum::getSuccessDatum((new \backend\modules\Admin\model\Assignment($id))->requireUser()->adminFields());
    }

    /**
     * Deletes an existing User model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param integer $id
     * @return mixed
     */
    public function actionDelete($id)
    {
        RbacMutation::run(function ($manager) use ($id) {
            $user = (new \backend\modules\Admin\model\Assignment($id))->requireUser();
            $manager->revokeAll($user->id);
            if (!$user->delete()) {
                throw new \yii\web\ConflictHttpException('管理员删除失败。');
            }
        });
        return ResponseDatum::getSuccessDatum();
    }

    /**
     * Login
     * @return string|\yii\web\Response
     */
    // public function actionLogin()
    // {
    //
    //     if (!Yii::$app->getUser()->isGuest) {
    //         return $this->goHome();
    //     }
    //
    //     $model = new LoginForm();
    //     if ($model->load(Yii::$app->getRequest()->post()) && $model->login()) {
    //         return $this->goHome();
    //     } else {
    //         return $this->render('login', [
    //             'model' => $model,
    //         ]);
    //     }
    // }

    /**
     * Login
     * @return array
     */
    public function actionLogin()
    {

        $model = new LoginForm();
        if ($model->load(Yii::$app->getRequest()->post()) && $model->login()) {
            return ResponseDatum::getSuccessDatum($model->getUser());
        } else {
            return ResponseDatum::getErrorDatum($model->errors, ['msg' => $model->getErrors()]);
        }
    }

    /**
     * Logout
     * @return string|\yii\web\Response
     */
    public function actionLogout()
    {
        Yii::$app->getUser()->logout();

        return $this->goHome();
    }

    /**
     * Signup new user
     * @return string|\yii\web\Response
     */
    public function actionSignup()
    {
        $model = new Signup();
        if ($model->load(Yii::$app->getRequest()->post())) {
            if ($user = $model->signup()) {
                return $this->goHome();
            }
        }

        return $this->render('signup', [
            'model' => $model,
        ]);
    }

    /**
     * Request reset password
     * @return string|\yii\web\Response
     */
    public function actionRequestPasswordReset()
    {
        $model = new PasswordResetRequest();
        if ($model->load(Yii::$app->getRequest()->post()) && $model->validate()) {
            if ($model->sendEmail()) {
                Yii::$app->getSession()->setFlash('success', 'Check your email for further instructions.');

                return $this->goHome();
            } else {
                Yii::$app->getSession()->setFlash('error', 'Sorry, we are unable to reset password for email provided.');
            }
        }

        return $this->render('requestPasswordResetToken', [
            'model' => $model,
        ]);
    }

    /**
     * Reset password
     * @return string|\yii\web\Response
     */
    public function actionResetPassword($token)
    {
        try {
            $model = new ResetPassword($token);
        } catch (InvalidParamException $e) {
            throw new BadRequestHttpException($e->getMessage());
        }

        if ($model->load(Yii::$app->getRequest()->post()) && $model->validate() && $model->resetPassword()) {
            Yii::$app->getSession()->setFlash('success', 'New password was saved.');

            return $this->goHome();
        }

        return $this->render('resetPassword', [
            'model' => $model,
        ]);
    }

    /**
     * Reset password
     * @return string|\yii\web\Response
     */
    public function actionChangePassword()
    {
        $model = new ChangePassword();
        if ($model->load(Yii::$app->getRequest()->post()) && $model->change()) {
            return $this->goHome();
        }

        return $this->render('change-password', [
            'model' => $model,
        ]);
    }

    /**
     * Activate new user
     * @param integer $id
     * @return type|\yii\web\Response
     * @throws UserException
     * @throws NotFoundHttpException
     */
    public function actionActivate($id)
    {
        /* @var $user User */
        $user = $this->findModel($id);
        if ($user->status == UserStatus::INACTIVE) {
            $user->status = UserStatus::ACTIVE;
            if ($user->save()) {
                return $this->goHome();
            } else {
                $errors = $user->firstErrors;
                throw new UserException(reset($errors));
            }
        }
        return $this->goHome();
    }

    /**
     * Finds the User model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return BeUser the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = BeUser::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }

    /**
     * Assign items
     * @param string $id
     * @return array
     */
    public function actionAssign($id)
    {
        $assignment = new Assignment($id);
        $count = $assignment->grant(Yii::$app->request->post('items', []));
        return array_merge($assignment->getItems(), ['success' => $count]);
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


}
