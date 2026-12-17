<?php

namespace frontend\modules\Attachments\controllers;

use yii\web\Controller;

/**
 * Default controller for the `attachments` module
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
