<?php

namespace common\models\c2\query;

use yii\db\ActiveQuery;

/** Codex：供前台列表和详情复用的公开状态查询。 */
class BlindBoxPartyQuery extends ActiveQuery
{
    public function published()
    {
        return $this->andWhere(['status' => 1]);
    }
}
