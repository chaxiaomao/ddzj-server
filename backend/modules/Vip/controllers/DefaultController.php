<?php

namespace backend\modules\Vip\controllers;

use yii\web\Controller;

/**
 * Default controller for the `vip` module
 */
class DefaultController extends Controller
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
