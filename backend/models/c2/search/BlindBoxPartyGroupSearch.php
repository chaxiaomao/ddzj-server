<?php

namespace backend\models\c2\search;

use yii\web\BadRequestHttpException;

class BlindBoxPartyGroupSearch extends \common\models\c2\search\BlindBoxPartyGroupSearch
{
    public function loadQuery(array $params): self
    {
        $this->load($params, '');
        if (!$this->validate()) {
            throw new BadRequestHttpException('组局、场次、桌位或分页参数无效。');
        }
        return $this;
    }
}
