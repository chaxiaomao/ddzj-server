<?php

namespace frontend\modules\BlindBoxParty\controllers;

use common\rest\models\c2\statics\ResponseDatum;
use frontend\controllers\BaseController;
use frontend\models\c2\entity\BlindBoxParty;
use frontend\models\c2\search\BlindBoxPartySearch;
use Yii;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;

/** Codex：公开读取城市组局活动列表和详情。 */
class DefaultController extends BaseController
{
    public $serializer = [
        'class' => 'common\rest\components\Serializer',
        'collectionEnvelope' => 'blind_box_parties',
    ];

    protected function verbs()
    {
        return ['index' => ['GET', 'HEAD'], 'view' => ['GET', 'HEAD']];
    }

    public function actionIndex()
    {
        $searchModel = new BlindBoxPartySearch();
        return $searchModel->search(Yii::$app->request->queryParams);
    }

    public function actionView($id)
    {
        if (!is_scalar($id) || !preg_match('/\A[1-9][0-9]{0,18}\z/', (string) $id)) {
            throw new BadRequestHttpException('无效的组局活动 ID');
        }
        $party = BlindBoxParty::find()->published()->andWhere(['id' => $id])->one();
        if ($party === null) {
            throw new NotFoundHttpException('该组局活动不存在或已下架');
        }
        return ResponseDatum::getSuccessDatum(['blind_box_party' => $party->detail()]);
    }
}
