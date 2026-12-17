<?php

namespace backend\modules\CommonResource\controllers;

use common\models\c2\entity\Partner;
use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use yii\web\Controller;

/**
 * Default controller for the `common-resource` module
 */
class DefaultController extends AuthController
{
    /**
     * Renders the index view for the module
     * @return string
     */
    public function actionIndex()
    {
        return $this->render('index');
    }


}
