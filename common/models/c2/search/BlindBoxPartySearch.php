<?php

namespace common\models\c2\search;

use common\models\c2\entity\BlindBoxParty;
use yii\base\Model;
use yii\data\ActiveDataProvider;

/** Codex：加载 Yii2 嵌套查询参数并构建分页数据。 */
class BlindBoxPartySearch extends BlindBoxParty
{
    public function scenarios()
    {
        return Model::scenarios();
    }

    public function rules()
    {
        return [
            ['city_code', 'required'],
            ['city_code', 'match', 'pattern' => '/\A[0-9]{6}\z/'],
            ['kind', 'in', 'range' => BlindBoxParty::kinds()],
        ];
    }

    protected function createProvider($query, array $params)
    {
        return new ActiveDataProvider([
            'query' => $query,
            'sort' => false,
            'pagination' => [
                'params' => $params,
                'defaultPageSize' => 20,
                'pageSizeLimit' => [1, 50],
                'validatePage' => false,
            ],
        ]);
    }

    public function search($params)
    {
        $this->load($params);
        $query = BlindBoxParty::find()->orderBy(['starts_at' => SORT_ASC, 'id' => SORT_ASC]);
        if ($this->validate()) {
            $query->andWhere(['city_code' => $this->city_code])->andFilterWhere(['kind' => $this->kind]);
        } else {
            $query->andWhere('0=1');
        }
        return $this->createProvider($query, $params);
    }
}
