<?php

namespace service\models\c2\search;

use common\models\c2\entity\Posts;
use common\models\c2\statics\PostsDetailMetaKey;
use common\models\c2\statics\TaxonomyType;
use Yii;
use yii\data\ActiveDataProvider;
use yii\helpers\ArrayHelper;

class EngineeringSearch extends Posts
{

    public $search_keyword;
    public $slug;

    public $is_newest = false;
    public $published_day;

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return ArrayHelper::merge(parent::rules(), [
            [['is_newest', 'search_keyword', 'slug', 'recommend_type', 'match_type', 'published_day'], 'safe'],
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
            'v1_link' => function () {
                return $this->getPostsLink('information');
            },
            'terms' => function () {
                $data = [];
                foreach ($this->getTaxonomy()->all() as $item) {
                    $data[] = $item->name;
                }
                return $data;
            },
            'country' => function () {
                return $this->getMetasByKey(PostsDetailMetaKey::POSTING_COMPANY);
            },
            'location' => function () {
                return $this->getMetasByKey(PostsDetailMetaKey::PROJECT_LOCATION);
            },
            'budget' => function () {
                return $this->getMetasByKey(PostsDetailMetaKey::BUDGET);
            },
            'deadline' => function () {
                return $this->getMetasByKey(PostsDetailMetaKey::DEADLINE);
            },
            'is_stage_opening' => function () {
                return $this->isStageOpening();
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
        $query->andWhere(['t1.taxonomy' => TaxonomyType::ENGINEERING_TYPE]);
        if ($this->slug != 'zhongdianxiangmu') {
            $query->andWhere(['t1.slug' => !empty($this->slug) ? $this->slug : 'gongchengleixiangmu']);
        }

        if ($this->slug == 'zhongdianxiangmu') {
            $query->leftJoin('{{%terms_posts_rs}} as rs2', '{{%posts}}.id = rs2.entity_id');
            $query->leftJoin('{{%terms}} as t2', 't2.id = rs2.term_id');
            $query->andWhere(['t2.taxonomy' => TaxonomyType::POSTS_TAG, 't2.slug' => $this->slug]);
        }

        if (!empty($this->published_day)) {
            if (is_numeric(intval($this->published_day))) {
                $time = date('Y-m-d', time() - 60 * 60 * 24 * $this->published_day);
                $query->andFilterWhere(['>=', 'published_at', $time]);
            }
        }

        $query->orderBy(['position' => SORT_DESC]);

        if ($this->is_newest) {
            $query->orderBy(['published_at' => SORT_DESC]);
        }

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

    public static function getLastX($pageSize = 6, $taxonomy = '', $slug = '')
    {

        $query = self::find();

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => $pageSize, // 你想要的每页数量
            ],
        ]);

        if (!empty($taxonomy) && !empty($slug)) {
            $subQuery = self::find();
            $subQuery->joinWith([
                'terms' => function (\yii\db\ActiveQuery $q) use ($taxonomy, $slug) {
                    $q->andWhere([
                        'slug' => $slug,
                        'taxonomy' => $taxonomy,
                    ]);
                }
            ]);
            $query->from(['posts' => $subQuery]);
        }

        // $query->with('postsTypes', 'tags');
        $query->joinWith([
            'terms' => function(\yii\db\ActiveQuery $q) {
                $q->andWhere([
                    'taxonomy' => TaxonomyType::ENGINEERING_TYPE,
                ]);
            }
        ]);
        $query->orderBy(['published_at' => SORT_DESC]);
        return $dataProvider->getModels();
    }

    public function generateMetaData($model)
    {
        $data = [
            'public_info' => [],
            'base_info' => [],
            'qualification_info' => [],
            'rule_info' => [],
            'requirement_info' => [],
        ];

        $public_info_metas = [
            PostsDetailMetaKey::PROJECT_NAME,
            PostsDetailMetaKey::DEADLINE,
            PostsDetailMetaKey::STATE,
            PostsDetailMetaKey::STATE_DESC,
            PostsDetailMetaKey::SERVICE_URL,
        ];
        $base_info_metas = [
            PostsDetailMetaKey::ORDER_NO,
            PostsDetailMetaKey::PROJECT_TYPE,
            PostsDetailMetaKey::PROJECT_CATEGORY,
            PostsDetailMetaKey::PROJECT_LOCATION,
            PostsDetailMetaKey::BUDGET,
        ];

        foreach ($public_info_metas as $meta) {
            $data['public_info'][$meta] = ['label' => PostsDetailMetaKey::getLabel($meta), 'value' => $model->getMetasByKey($meta)];
        }
        foreach ($base_info_metas as $meta) {
            $data['base_info'][] = ['label' => PostsDetailMetaKey::getLabel($meta), 'key' => $meta, 'value' => $model->getMetasByKey($meta)];
        }
        $data['public_info']['project_state'] = $model->isStageOpening() ? '报名中' : $model->getMetasByKey(PostsDetailMetaKey::STATE);

        if (!Yii::$app->user->isVip()) {
            return $data;
        }
        $qualification_info_metas = [
            PostsDetailMetaKey::QUALIFICATION_REVIEW_METHOD,
            PostsDetailMetaKey::SUPPLIER_QUALIFICATION_REQUIREMENTS,
            PostsDetailMetaKey::BID_MARGIN_REQUIREMENTS,
        ];

        $rule_info_info_metas = [
            PostsDetailMetaKey::QUOTE_METHOD,
            PostsDetailMetaKey::DEAL_MECHANISM,
            PostsDetailMetaKey::MINIMUM_BIDDERS_REQUIRED,
            PostsDetailMetaKey::MINIMUM_VALID_QUOTATIONS_REQUIRED,
        ];

        foreach ($qualification_info_metas as $meta) {
            $data['qualification_info'][] = ['label' => PostsDetailMetaKey::getLabel($meta), 'key' => $meta, 'value' => $model->getMetasByKey($meta)];
        }

        foreach ($rule_info_info_metas as $meta) {
            $data['rule_info'][] = ['label' => PostsDetailMetaKey::getLabel($meta), 'key' => $meta, 'value' => $model->getMetasByKey($meta)];
        }

        $type = $model->getProjectType();

        if ($type == 1) {
            $requirement_info_metas = [
                PostsDetailMetaKey::QUOTATION_REQUEST,
                PostsDetailMetaKey::CONSTRUCTION_PERIOD,
                PostsDetailMetaKey::CONSTRUCTION_LOCATION,
                PostsDetailMetaKey::WARRANT_AND_SERVICE_REQUIREMENTS,
                PostsDetailMetaKey::SIGNING_TIME,
                PostsDetailMetaKey::OTHER_REQUIREMENTS,
            ];
            // $requirement_items_info_metas = [
            //     PostsMetaKey::ITEM_NO,
            //     PostsMetaKey::ITEM_NAME,
            //     PostsMetaKey::CONTRACT_SCOPE,
            //     PostsMetaKey::QUALITY_GRADE_REQUIREMENTS,
            //     PostsMetaKey::ITEM_NUM,
            //     PostsMetaKey::ITEM_UNIT,
            //     PostsMetaKey::CURRENCY,
            //     PostsMetaKey::ITEM_BUDGET_UNIT_PRICE,
            //     PostsMetaKey::ITEM_TOTAL_AMOUNT,
            // ];
            foreach ($requirement_info_metas as $meta) {
                $data['requirement_info']['info'][] = ['label' => PostsDetailMetaKey::getLabel($meta), 'key' => $meta, 'value' => $model->getMetasByKey($meta)];
            }
            foreach ($model->getMetasByKey('items') as $items) {
                $item_name = $items['item_name'];
                foreach ($items as $key => $item) {
                    $data['requirement_info']['items'][$item_name][] = ['label' => PostsDetailMetaKey::getLabel($key), 'key' => $key, 'value' => $item];
                }
            }
        }
        if ($type == 2) {
            $requirement_info_metas = [
                PostsDetailMetaKey::QUOTATION_REQUEST,
                PostsDetailMetaKey::SERVICE_LOCATION,
                PostsDetailMetaKey::SIGNING_TIME,
                PostsDetailMetaKey::OTHER_REQUIREMENTS,
            ];
            foreach ($requirement_info_metas as $meta) {
                $data['requirement_info']['info'][] = ['label' => PostsDetailMetaKey::getLabel($meta), 'key' => $meta, 'value' => $model->getMetasByKey($meta)];
            }
            foreach ($model->getMetasByKey('items') as $items) {
                $item_name = $items['item_name'];
                foreach ($items as $key => $item) {
                    $data['requirement_info']['items'][$item_name][] = ['label' => PostsDetailMetaKey::getLabel($key), 'key' => $key, 'value' => $item];
                }
            }
        }
        if ($type == 3) {
            $requirement_info_metas = [
                PostsDetailMetaKey::QUOTATION_REQUEST,
                PostsDetailMetaKey::ACCEPT_OTHER_BRANDS,
                PostsDetailMetaKey::DELIVERY_TIME,
                PostsDetailMetaKey::DELIVERY_LOCATION,
                PostsDetailMetaKey::WARRANT_AND_SERVICE_REQUIREMENTS,
                PostsDetailMetaKey::SIGNING_TIME,
            ];
            foreach ($requirement_info_metas as $meta) {
                $data['requirement_info']['info'][] = ['label' => PostsDetailMetaKey::getLabel($meta), 'key' => $meta, 'value' => $model->getMetasByKey($meta)];
            }
            foreach ($model->getMetasByKey('items') as $items) {
                $item_name = $items['item_name'];
                foreach ($items as $key => $item) {
                    $data['requirement_info']['items'][$item_name][] = ['label' => PostsDetailMetaKey::getLabel($key), 'key' => $key, 'value' => $item];
                }
            }
        }

        return $data;
    }


    public function getPostsTypes()
    {
        // return $this->hasMany(Terms::className(), ['id' => 'term_id'])
        //     ->viaTable('{{%terms_posts_rs}}', ['entity_id' => 'id'])
        //     ->where(['{{%terms}}.taxonomy' => Terms::ENGINEERING_TYPE]);
        return $this->getTerms()->where(['{{%terms}}.taxonomy' => TaxonomyType::ENGINEERING_TYPE]);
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
