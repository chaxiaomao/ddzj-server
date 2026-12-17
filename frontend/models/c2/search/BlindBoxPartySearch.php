<?php

namespace frontend\models\c2\search;

use DateTimeImmutable;
use DateTimeZone;
use frontend\models\c2\entity\BlindBoxParty;
use yii\web\BadRequestHttpException;

/** Codex：客户端分页只公开该城市仍有场次或可补位的活动。 */
class BlindBoxPartySearch extends \common\models\c2\search\BlindBoxPartySearch
{
    public function search($params)
    {
        $this->load($params);
        if (!$this->validate()) {
            $errors = $this->getFirstErrors();
            throw new BadRequestHttpException(reset($errors) ?: '无效的组局筛选条件');
        }

        $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Shanghai'));
        $cutoff = $today->format('Y-m-d H:i:s');
        $query = BlindBoxParty::find()->published()
            ->andWhere(['city_code' => $this->city_code])
            ->andFilterWhere(['kind' => $this->kind])
            ->andWhere(['or', ['>=', 'starts_at', $cutoff], ['>=', 'alternate_starts_at', $cutoff],
                ['>=', 'extra_starts_at', $cutoff], ['today_bookable' => 1]])
            ->orderBy(['starts_at' => SORT_ASC, 'id' => SORT_ASC]);

        return $this->createProvider($query, $params);
    }
}
