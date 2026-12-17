<?php

namespace service\models\c2\entity;

use common\components\behaviors\AttachmentBehavior;
use common\models\c2\entity\Posts as BaseModel;
use common\models\c2\statics\PostsMetaKey;
use common\models\c2\statics\PostsDetailMetaKey;
use common\models\c2\statics\TaxonomyType;
use Yii;
use yii\helpers\ArrayHelper;

class News extends BaseModel
{


    public function fields()
    {

        return array_merge(parent::fields(), [
            'terms' => function (News $model) {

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

    public function getPostsTypes()
    {
        // return $this->hasMany(Terms::className(), ['id' => 'term_id'])
        //     ->viaTable('{{%terms_posts_rs}}', ['entity_id' => 'id'])
        //     ->where(['{{%terms}}.taxonomy' => Terms::ENGINEERING_TYPE]);
        return $this->getTerms()->where(['{{%terms}}.taxonomy' => TaxonomyType::ENGINEERING_TYPE]);
    }


}
