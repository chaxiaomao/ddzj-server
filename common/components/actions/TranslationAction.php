<?php

namespace common\components\actions;

use common\rest\models\c2\statics\ResponseDatum;
use Yii;
use yii\base\Action;
use yii\web\HttpException;
use yii\web\Response;

class TranslationAction extends \yii\rest\Action
{
    public $entityIdAttribute = 'entity_id';

    public function run()
    {
        $id = Yii::$app->request->get('id');
        $language = Yii::$app->request->get('language', '');

        // if (empty($language)) {
        //     throw new HttpException(404, Yii::t('cza', 'Language ({s1}) Not Found!', ['s1' => $language]));
        // }

        $model = $this->controller->retrieveModel($id);
        $translationModel = $model->getTranslationModel($language);

        if ($translationModel->load(Yii::$app->request->post())) {
            if (strtolower($translationModel->language) == strtolower($language)) {
            // if ($translationModel->language == strtolower($language)) {
                if ($translationModel->save()) {
                    return ResponseDatum::getSuccessDatum($translationModel);
                } else {
                    return ResponseDatum::getErrorDatum($translationModel->errors);
                }
            }
        }

        return ResponseDatum::getSuccessDatum($translationModel);
        // $params = Yii::$app->request->post();
        //
        // if (!isset($params['language'])) {
        //     throw new HttpException(404, Yii::t('cza', 'Language ({s1}) Not Found!', ['s1' => $params['language']]));
        // }
        //
        // if (isset($params[$this->entityIdAttribute])) {
        //     $model = $this->controller->retrieveModel($params[$this->entityIdAttribute]);
        // } else {
        //     throw new HttpException(404, Yii::t('cza', 'Associated entity not found!'));
        // }
        //
        // $translationModel = $model->getTranslationModel($params['language']);
        //
        // if ($translationModel->load($params)) {
        //     if ($translationModel->save()) {
        //         Yii::$app->response->format = Response::FORMAT_JSON;
        //         return ResponseDatum::getSuccessDatum($translationModel);
        //     }
        // }
        // return ResponseDatum::getErrorDatum($model->errors);
    }

}