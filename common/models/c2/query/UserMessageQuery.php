<?php

namespace common\models\c2\query;

use yii\db\ActiveQuery;

class UserMessageQuery extends ActiveQuery
{
    public function inbox($userId): self
    {
        return $this->andWhere(['user_id' => $userId, 'status' => 1]);
    }
}
