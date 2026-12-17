<?php

namespace common\models\c2\search;

use common\models\c2\entity\BlindBoxPartyCity;
use yii\base\Model;
use yii\data\ActiveDataProvider;

/** Codex：为管理端列出城市以及启用状态。 */
class BlindBoxPartyCitySearch extends BlindBoxPartyCity
{
    public function scenarios()
    {
        return Model::scenarios();
    }

    public function rules()
    {
        return [
            [['code', 'name'], 'string', 'max' => 32],
            ['status', 'in', 'range' => [0, 1]],
        ];
    }

    public function search($params)
    {
        $query = BlindBoxPartyCity::find()->orderBy(['position' => SORT_ASC, 'code' => SORT_ASC]);
        $this->load($params);
        if ($this->validate()) {
            $query->andFilterWhere(['code' => $this->code, 'status' => $this->status])
                ->andFilterWhere(['like', 'name', $this->name]);
        } else {
            $query->andWhere('0=1');
        }
        return new ActiveDataProvider(['query' => $query, 'pagination' => ['defaultPageSize' => 20]]);
    }
}
