<?php

namespace common\models\c2\query;

use yii\db\ActiveQuery;

/** Codex：筛选首页可选择的开放城市。 */
class BlindBoxPartyCityQuery extends ActiveQuery
{
    public function active()
    {
        return $this->andWhere(['status' => 1]);
    }
}
