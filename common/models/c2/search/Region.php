<?php

namespace common\models\c2\search;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\c2\entity\Region as RegionModel;

/**
 * Region represents the model behind the search form about `common\models\c2\entity\Region`.
 */
class Region extends RegionModel
{
    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['id', 'position'], 'integer'],
            [['type', 'code', 'label', 'status', 'created_at', 'updated_at'], 'safe'],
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

    public function all()
    {
        return RegionModel::find()
            ->alias('a')
            ->select('a.*, rs.child_id, rs.parent_id')
            ->leftJoin('{{%region_rs}} as rs', 'rs.child_id = a.id')
            ->orderBy(['a.type' => SORT_ASC])
            ->asArray()
            ->all();
        // $data = RegionModel::find()->where(['type' => 1])->asArray()->all();
        // $ins = [];
        // foreach ($data as $datum) {
        //     Yii::$app->db->createCommand()
        //         ->insert('{{%region_rs}}', [
        //             'parent_id' => 0,
        //             'child_id' => $datum['id'],
        //             'status' => 1,
        //             'position' => 0,
        //         ])->execute();
        // }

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
        $query = RegionModel::find();

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'sortParam' => $this->getSortParamName(),
            ],
            'pagination' => [
                'pageParam' => $this->getPageParamName(),
                'pageSize' => 20,
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere([
            'id' => $this->id,
            'type' => $this->type,
        ]);

        $query
            ->andFilterWhere(['like', 'code', $this->code])
            ->andFilterWhere(['like', 'label', $this->label]);

        return $dataProvider;
    }
    
    public function getPageParamName($splitor = '-'){
        $name = "RegionModelPage";
        return \Yii::$app->czaHelper->naming->toSplit($name);
    }
    
    public function getSortParamName($splitor = '-'){
        $name = "RegionModelSort";
        return \Yii::$app->czaHelper->naming->toSplit($name);
    }
}
