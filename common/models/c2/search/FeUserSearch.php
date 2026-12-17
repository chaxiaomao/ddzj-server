<?php

namespace common\models\c2\search;

use common\models\c2\entity\FeUser;
use yii\data\ActiveDataProvider;

class FeUserSearch extends FeUser
{
    public function rules()
    {
        return [
            [['id', 'status'], 'integer'],
            [['username', 'display_name', 'mobile_number'], 'string', 'max' => 255],
        ];
    }

    /** Codex：按用户的基本资料筛选，凭据字段不参与搜索。 */
    public function search($params)
    {
        $query = FeUser::find();
        $provider = new ActiveDataProvider(['query' => $query]);
        $this->load($params);
        if (!$this->validate()) {
            $query->andWhere('0=1');
            return $provider;
        }

        $query->andFilterWhere(['id' => $this->id, 'status' => $this->status])
            ->andFilterWhere(['like', 'username', $this->username])
            ->andFilterWhere(['like', 'display_name', $this->display_name])
            ->andFilterWhere(['mobile_number' => $this->mobile_number]);

        return $provider;
    }
}
