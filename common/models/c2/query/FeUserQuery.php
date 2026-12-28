<?php

namespace common\models\c2\query;

use cza\base\models\statics\EntityModelStatus;

class FeUserQuery extends LockingActiveQuery
{
    public function active()
    {
        return $this->andWhere(['status' => EntityModelStatus::STATUS_ACTIVE]);
    }
}
