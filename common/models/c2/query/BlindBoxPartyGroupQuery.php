<?php

namespace common\models\c2\query;

use yii\db\ActiveQuery;

class BlindBoxPartyGroupQuery extends ActiveQuery
{
    public function forParty($partyId)
    {
        return $this->andWhere(['party_id' => $partyId, 'status' => 1]);
    }
}
