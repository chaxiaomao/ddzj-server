<?php

namespace backend\controllers;

use common\models\c2\entity\BlindBoxPartyCity;
use common\models\c2\statics\BlindBoxPartyKindType;
use common\models\c2\statics\BlindBoxPartyTableType;
use common\models\c2\statics\EntityAttachmentType;
use common\rest\controllers\Controller;
use common\rest\models\c2\statics\ResponseDatum;
use Yii;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\web\Response;

/**
 * Site controller
 */
class SiteController extends Controller
{



    public function actionIndex()
    {
        return '';
    }

    public function actionSettings()
    {
        return ResponseDatum::getSuccessDatum([
            'entity_attachment_type' => EntityAttachmentType::getHashMap('id', 'label'),
            'blind_box_party' => [
                'cities' => BlindBoxPartyCity::find()->select(['id' => 'code', 'label' => 'name'])
                    ->orderBy(['position' => SORT_ASC, 'code' => SORT_ASC])->asArray()->all(),
                'kinds' => array_values(BlindBoxPartyKindType::getData()),
                'table_types' => array_values(BlindBoxPartyTableType::getData()),
            ],
        ]);
    }

}
