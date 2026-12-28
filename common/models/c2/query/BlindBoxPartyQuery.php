<?php

namespace common\models\c2\query;

/** Codex：供前台列表和详情复用的公开状态查询。 */
class BlindBoxPartyQuery extends LockingActiveQuery
{
    public function published()
    {
        return $this->andWhere(['status' => 1]);
    }
}
