<?php

namespace service\models\c2\search;

use common\models\c2\entity\Posts;
use common\models\c2\statics\PostsDetailMetaKey;
use common\models\c2\statics\TaxonomyType;
use Yii;
use yii\data\ActiveDataProvider;
use yii\helpers\ArrayHelper;

class NewsSearch extends Posts
{

    // public $search_keyword;
    // public $slug;

    // public $is_newest = false;
    // public $published_day;

    public $term_id;

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return ArrayHelper::merge(parent::rules(), [
            [['is_newest', 'search_keyword', 'slug', 'recommend_type', 'match_type', 'published_day', 'term_id'], 'safe'],
        ]);
    }

    public function fields()
    {
        $fields = parent::fields();
        unset($fields['post_content']);

        return array_merge($fields, [
            'id' => function () {
                return $this->getPostId();
            },
            'terms' => function () {
                return [
                    'tags' => $this->getTaxonomy()->all(),
                    'cate' => $this->getTaxonomy(TaxonomyType::NEWS_CATEGORY)->all(),
                ];
            },
            'cover' => function () {
                return $this->getPostsCover();
                // return $model->getOriginalUrl('cover', ImageSize::ORGINAL);
            },
        ]);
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
                // 'defaultOrder' => [
                //     'id' => SORT_DESC
                // ]
            ],
            'pagination' => [
                'pageParam' => $this->getPageParamName(),
                'pageSize' => isset($params['pageSize']) ? $params['pageSize'] : 10,
            ],
        ]);

        $this->load($params);

        $query->leftJoin('{{%terms_posts_rs}} as rs1', '{{%posts}}.id = rs1.entity_id');
        $query->leftJoin('{{%terms}} as t1', 't1.id = rs1.term_id');
        $query->andWhere(['t1.taxonomy' => !empty($this->taxonomy) ? $this->taxonomy : TaxonomyType::NEWS_TYPE]);


        if (!empty($this->term_id)) {
            $query->leftJoin('{{%terms_posts_rs}} as rs2', '{{%posts}}.id = rs2.entity_id');
            $query->leftJoin('{{%terms}} as t2', 't2.id = rs2.term_id');
            $query->andWhere(['t2.id' => $this->term_id]);
        }

        $query->orderBy(['published_at' => SORT_DESC]);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere([
            'id' => $this->id,
            'read_num' => $this->read_num,
            // 'published_at' => $this->published_at,
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'position' => $this->position,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'status' => $this->status,
        ]);

        $query->andFilterWhere(['like', 'post_title', $this->post_title])
            ->andFilterWhere(['like', 'post_username', $this->post_username])
            ->andFilterWhere(['like', 'post_company', $this->post_company])
            ->andFilterWhere(['like', 'post_tel', $this->post_tel])
            ->andFilterWhere(['like', 'post_email', $this->post_email])
            ->andFilterWhere(['like', 'status', $this->status]);

        return $dataProvider;
    }


    public function getPageParamName($splitor = '-')
    {
        // $name = "ProjectSearchPage";
        // return \Yii::$app->czaHelper->naming->toSplit($name);
        return 'page';
    }

    public function getSortParamName($splitor = '-')
    {
        $name = "EngineeringSearchSort";
        return \Yii::$app->czaHelper->naming->toSplit($name);
    }

}
