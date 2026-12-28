<?php

namespace common\models\c2\search;

use common\models\c2\entity\UserMessage;
use yii\data\ActiveDataProvider;

class UserMessageSearch extends UserMessage
{
    public function search($userId): ActiveDataProvider
    {
        return new ActiveDataProvider([
            'query' => static::find()->inbox($userId)->orderBy(['updated_at' => SORT_DESC, 'id' => SORT_DESC]),
            'pagination' => ['pageSize' => 20],
            'sort' => false,
        ]);
    }
}
