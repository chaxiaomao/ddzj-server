<?php

namespace backend\models\c2\search;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\c2\entity\Company;

/**
 * CompanySearch represents the model behind the search form about `common\models\c2\entity\Company`.
 */
class CompanySearch extends Company
{
    public $is_oversea;

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['id', 'user_id', 'country_id'], 'integer'],
            [['name', 'social_credit_code', 'address',
                'general', 'legal_person', 'register_date', 'business_detail',
                'contract_name', 'contract_mobile', 'sms_code', 'tel', 'email',
                'website', 'business_state', 'state', 'status', 'certified_at',
                'created_at', 'updated_at', 'country_id', 'is_oversea'], 'safe'],
            [['register_capital'], 'number'],
        ];
    }

    /**
     * @inheritdoc
     */
    public function scenarios()
    {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     *
     * @return ActiveDataProvider
     */
    public function search($params)
    {
        $query = self::find();

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'sortParam' => $this->getSortParamName(),
            ],
            'pagination' => [
                'pageParam' => $this->getPageParamName(),
                'pageSize' => isset($params['pageSize']) ? $params['pageSize'] : 10,
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        if ($this->is_oversea == 1) {
            $query->andFilterWhere(['not', ['country_id' => 3469]]);
        } else {
            $query->andFilterWhere(['country_id' => 3469]);
        }

        $query->andFilterWhere([
            'id' => $this->id,
            'user_id' => $this->user_id,
            'register_capital' => $this->register_capital,
            'register_date' => $this->register_date,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ]);

        $query->andFilterWhere(['like', 'name', $this->name])
            ->andFilterWhere(['like', 'social_credit_code', $this->social_credit_code])
            ->andFilterWhere(['like', 'address', $this->address])
            ->andFilterWhere(['like', 'gender', $this->gender])
            ->andFilterWhere(['like', 'legal_person', $this->legal_person])
            ->andFilterWhere(['like', 'business_detail', $this->business_detail])
            ->andFilterWhere(['like', 'contract_name', $this->contract_name])
            ->andFilterWhere(['like', 'contract_mobile', $this->contract_mobile])
            ->andFilterWhere(['like', 'sms_code', $this->sms_code])
            ->andFilterWhere(['like', 'tel', $this->tel])
            ->andFilterWhere(['like', 'email', $this->email])
            ->andFilterWhere(['like', 'website', $this->website])
            ->andFilterWhere(['like', 'certified_at', $this->certified_at])
            ->andFilterWhere(['like', 'state', $this->state])
            ->andFilterWhere(['like', 'business_state', $this->business_state])
            ->andFilterWhere(['like', 'status', $this->status]);

        $query->orderBy(['id' => SORT_DESC]);

        return $dataProvider;
    }
    
    public function getPageParamName($splitor = '-'){
        // $name = "CompanyPage";
        // return \Yii::$app->czaHelper->naming->toSplit($name);
        return 'page';
    }
    
    public function getSortParamName($splitor = '-'){
        $name = "CompanySort";
        return \Yii::$app->czaHelper->naming->toSplit($name);
    }
}
