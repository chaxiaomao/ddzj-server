<?php

namespace common\models\c2\query;

use common\models\c2\entity\FeUser;
use yii\db\ActiveQuery;

class FeUserQuery extends ActiveQuery
{
    public function active()
    {
        return $this->andWhere(['status' => FeUser::STATUS_ACTIVE]);
    }
}
