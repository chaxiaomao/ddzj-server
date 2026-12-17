<?php

namespace service\models\c2\search;

use common\models\c2\entity\ProjectApplication;
use common\models\c2\statics\PostsDetailMetaKey;
use common\models\c2\statics\TaxonomyType;
use Yii;
use yii\data\ActiveDataProvider;

class ProjectApplicationSearch extends ProjectApplication
{


    public function fields()
    {
        $fields = parent::fields();

        $posts = $this->post;
        return array_merge($fields, [
            'post_title' => function () use ($posts) {
                return !is_null($posts) ? $posts->post_title : '';
            },
            'project_type' => function () use ($posts) {
                return !is_null($posts) ? $posts->getProjectType() : '';
            },
            'deadline' => function () use ($posts) {
                return !is_null($posts) ? $posts->getMetasByKey(PostsDetailMetaKey::DEADLINE) : null;
            },
            'is_stage_opening' => function () use ($posts) {
                return !is_null($posts) ? $posts->isStageOpening() : null;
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

        $query->orderBy(['id' => SORT_DESC]);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere([
            'uid' => $this->uid,
        ]);

        return $dataProvider;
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
