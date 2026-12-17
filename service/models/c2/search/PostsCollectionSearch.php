<?php

namespace service\models\c2\search;

use common\models\c2\entity\Collection;
use common\models\c2\entity\Posts;
use common\models\c2\statics\PostsDetailMetaKey;
use service\models\c2\entity\Engineering;
use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\c2\entity\Banner as BannerModel;
use yii\db\ActiveQuery;

/**
 * Banner represents the model behind the search form about `common\models\c2\entity\Banner`.
 */
class PostsCollectionSearch extends Collection
{

    public function fields()
    {

        return array_merge(parent::fields(), [
            'detail' => function() {
                return $this->posts;
            }
        ]);
    }
    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['type', 'entity_id', 'user_id', 'position', 'status'], 'integer'],
            [['created_at', 'updated_at'], 'safe'],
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
                'defaultOrder' => [
                    'id' => SORT_DESC
                ]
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
        $query->andFilterWhere([
            'id' => $this->id,
            'type' => $this->type,
            'entity_id' => $this->entity_id,
            'user_id' => $this->user_id,
            'status' => $this->status,
            'position' => $this->position,
        ]);

        return $dataProvider;
    }
    
    public function getPageParamName($splitor = '-'){
        // $name = "BannerModelPage";
        // return \Yii::$app->czaHelper->naming->toSplit($name);
        return 'page';
    }
    
    public function getSortParamName($splitor = '-'){
        $name = "CollectionSort";
        return \Yii::$app->czaHelper->naming->toSplit($name);
    }

    public function getPosts()
    {
        return $this->hasOne(EngineeringSearch::className(), ['id' => 'entity_id']);
    }

}
