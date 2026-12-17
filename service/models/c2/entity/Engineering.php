<?php

namespace service\models\c2\entity;

use common\components\behaviors\AttachmentBehavior;
use common\models\c2\entity\Posts;
use common\models\c2\statics\PostsMetaKey;
use common\models\c2\statics\PostsDetailMetaKey;
use common\models\c2\statics\TaxonomyType;
use Yii;
use yii\helpers\ArrayHelper;

class Engineering extends Posts
{


    public function fields()
    {

        return array_merge(parent::fields(), [
            'terms' => function (Posts $model) {
                $data = [];
                foreach ($model->getTaxonomy(\common\models\c2\statics\TaxonomyType::ENGINEERING_CATEGORY)->all() as $item) {
                    $data[] = $item->name;
                }
                return $data;
            },
            'project_detail' => function (Posts $model) {
                return $this->generateMetaData($model);
            },
            'country' => function (Posts $model) {
                return $this->country ? $model->country->label : '';
            },
            'project_docs' => function (Posts $model) {
                return $this->getAttachmentFilesByEntityClass(Posts::className(), 'project_file')->all();
            },
            // 'is_collected' => function (Posts $model) {
            //     return $this->getIsCollected();
            // },
        ]);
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


}
