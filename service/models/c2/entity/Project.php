<?php

namespace service\models\c2\entity;

use common\components\behaviors\AttachmentBehavior;
use common\helpers\SiteHelper;
use common\models\c2\entity\Collection;
use common\models\c2\entity\EntityAttachment;
use common\models\c2\entity\Posts;
use common\models\c2\entity\UnlockPosts;
use common\models\c2\statics\CollectionType;
use common\models\c2\statics\PostsMetaKey;
use common\models\c2\statics\PostsDetailMetaKey;
use common\models\c2\statics\TaxonomyType;
use cza\base\models\statics\EntityModelStatus;
use Yii;
use yii\data\ActiveDataProvider;
use yii\helpers\ArrayHelper;

class Project extends Posts
{

    public $isVipUser = false;
    public $project_meta;
    public $isUnlockedPosts = false;

    public function fields()
    {
        $fields = parent::fields();
        unset($fields['post_content']);

        $this->isVipUser = Yii::$app->user->isVip();

        $downloadLog = UnlockPosts::findOne(['uid' => Yii::$app->user->id, 'posts_id' => $this->id]);
        if ($downloadLog &&  $downloadLog->status == EntityModelStatus::STATUS_ACTIVE) {
            $this->isUnlockedPosts = true;
        }

        return array_merge($fields, [
            'terms' => function (Posts $model) {
                $data = [];
                foreach ($model->getTaxonomy(\common\models\c2\statics\TaxonomyType::POSTS_TAG)->all() as $item) {
                    $data[] = $item->name;
                }
                return $data;
            },
            'collected_id' => function () {
                $collection = Collection::findOne(['type' => CollectionType::POSTS, 'user_id' => Yii::$app->user->id, 'entity_id' => $this->id]);
                return $collection ? $collection->id : 0;
            },
            'is_stage_opening' => function () {
                return $this->isStageOpening();
            },
            'is_can_apply' => function () {
                return $this->isStageOpening();
            },
            'project_meta' => function () {
                return $this->getProjectMeta();
            },
            'is_unlocked' => function () {
                /// is_unlocked=true 前端显示已解锁
                /// is_unlocked=false 前端显示待解锁
                return $this->isUnlockedPosts;
            },
            'attachments' => function () {
                return $this->getProjectFiles();
            },
            'bidding_result' => function() {
                return $this->getBiddingResult();
            },
            // 'attachments' => function () {
            //     $files = $this->getAttachmentFilesByEntityClass(Posts::className(), 'project_file')->asArray()->all();
            //     foreach ($files as &$file) {
            //         if (preg_match('/\.(xls|xlsx)$/i', $file->extension)) {
            //             $file['icon'] = 'https://appimg.zycz.cn/store/files/20240515/附件2.png';
            //         } elseif ($file->extension == 'pdf') {
            //             $file['icon'] = 'https://appimg.zycz.cn/store/files/20240515/附件3.png';
            //         } else {
            //             $file['icon'] = 'https://appimg.zycz.cn/store/files/20240515/附件1.png';
            //         }
            //     }
            //     return $files;
            // },
        ]);
    }

    public function getProjectFiles()
    {
        $files = $this->getAttachmentFilesByEntityClass(Posts::className(), 'project_file')->all();
        $data = [
            'doc_files' => [],
            'excel_files' => [],
            'other_files' => [],
        ];
        foreach ($files as $file) {
            /** @var $file EntityAttachment */
            if (preg_match('/(doc|docx)$/i', $file->extension)) {
                $item['id'] = $file->id;
                $item['name'] = $file->name;
                $item['extension'] = $file->extension;
                $item['file_url'] = $this->isUnlockedPosts ? $file->getFilelUrl() : "";
                $data['doc_files'][] = $item;
                continue;
            }
            if (preg_match('/(xls|xlsx)$/i', $file->extension)) {
                $item['id'] = $file->id;
                $item['name'] = $file->name;
                $item['extension'] = $file->extension;
                $item['file_url'] = $this->isUnlockedPosts ? $file->getFilelUrl() : "";
                $data['excel_files'][] = $item;
                continue;
            }

            $item['id'] = $file->id;
            $item['name'] = $file->name;
            $item['extension'] = $file->extension;
            $item['file_url'] = $this->isUnlockedPosts ? $file->getFilelUrl() : "";
            $data['other_files'][] = $item;
        }
        return $data;
    }

    public function getProjectMeta()
    {
        if (!empty($this->project_meta)) {
            return $this->project_meta;
        }
        $metaModel = $this->getMetas(['meta_key' => PostsMetaKey::PROJECT_DETAIL_V2])->one();
        if ($metaModel) {
            return $this->project_meta = $this->getMetaV2($metaModel);
        } else {
            $metaModel = $this->getMetas(['meta_key' => PostsMetaKey::PROJECT_DETAIL])->one();
            if ($metaModel) {
                return $this->project_meta = $this->getMetaV1($metaModel);
            }
        }
    }


    public function getBiddingResult()
    {
        $projectMeta = $this->getProjectMeta();
        $data = [
            'bidding_ranking' => [],
            'project_contractor' => [],
            'other' => []
        ];
        if ($projectMeta) {
            $last_stage = end($projectMeta['form_data']['stages']);
            if ($last_stage && $last_stage['is_active']) {
                $query = ProjectBidding::find();
                $query->alias('pb');
                $query->select([
                    'pb.bidding_no',
                    'pb.company_id',
                    'pb.bidding_price',
                    'pb.price_unit',
                    'pb.position',
                    // 'com.name'
                ]);
                $query->where(['posts_id' => $this->id]);

                // $query->leftJoin('{{%company}} as com', 'pb.company_id = com.id');

                $data['bidding_ranking'] = $query->orderBy([
                    'bidding_price' => SORT_ASC,
                    'position' => SORT_DESC,
                ])->all();
            }
            return $data;
        }

        return $data;
    }

    public function getMetaV1($metaModel)
    {
        $metaValue = $metaModel ? json_decode($metaModel->meta_value, true) : null;

        if ($metaValue) {

            $data1 = [
                'label' => 'header',
                'value' => '公告基本信息',
                'icon' => 'https://appimg.zycz.cn/store/files/20240515/公告基本信息.png',
                'rows' => [],
            ];

            $basic_metas = [
                [PostsDetailMetaKey::ORDER_NO, PostsDetailMetaKey::PROJECT_NAME,],
                [PostsDetailMetaKey::PROJECT_TYPE, PostsDetailMetaKey::PURCHASING_COMPANY,],
                [PostsDetailMetaKey::PROJECT_CATEGORY, PostsDetailMetaKey::POSTING_COMPANY,],
                [PostsDetailMetaKey::BUDGET, PostsDetailMetaKey::PURCHASING_ADDRESS,],
                [PostsDetailMetaKey::PROJECT_LOCATION, PostsDetailMetaKey::CONTRACT_INFORMATION,],
            ];

            foreach ($basic_metas as $i => $metas) {
                $items = [];
                foreach ($metas as $j => $item) {
                    $items[] = [
                        'label' => PostsDetailMetaKey::getLabel($item),
                        'value' => $this->getMetasByKey($item),
                        'is_vip' => false,
                        'is_allow_display' => true,
                    ];
                }
                $data1['rows'][$i] = $items;
            }

            $table_data[] = $data1;

            $data2 = [
                'label' => 'header',
                'value' => '资格要求',
                'icon' => 'https://appimg.zycz.cn/store/files/20240515/公告基本信息.png',
                'rows' => [],
            ];
            $qualification_info_metas = [
                PostsDetailMetaKey::QUALIFICATION_REVIEW_METHOD,
                PostsDetailMetaKey::SUPPLIER_QUALIFICATION_REQUIREMENTS,
                PostsDetailMetaKey::BID_MARGIN_REQUIREMENTS,
            ];
            foreach ($qualification_info_metas as $i => $item) {
                $data2['rows'][$i][] = [
                    'label' => PostsDetailMetaKey::getLabel($item),
                    'value' => $this->getMetasByKey($item),
                    'is_vip' => false,
                    'is_allow_display' => true,
                ];
            }
            $table_data[] = $data2;

            $data3 = [
                'label' => 'header',
                'value' => '项目需求',
                'icon' => 'https://appimg.zycz.cn/store/files/20240515/公告基本信息.png',
                'rows' => [],
            ];
            $items = $this->getMetasByKey('items');
            if (!empty($items)) {
                foreach ($items as $i => $item) {
                    $row = [];
                    foreach ($item as $k => $v) {
                        $row[] = [
                            'label' => PostsDetailMetaKey::getLabel($k),
                            'value' => $v,
                            'is_vip' => false,
                            'is_allow_display' => true,
                        ];
                    }
                    $data3['rows'][$i] = $row;
                }
            }

            $type = $this->getProjectType();
            if ($type == 1) {
                $requirement_metas = [
                    PostsDetailMetaKey::QUOTATION_REQUEST,
                    PostsDetailMetaKey::CONSTRUCTION_PERIOD,
                    PostsDetailMetaKey::CONSTRUCTION_LOCATION,
                    PostsDetailMetaKey::WARRANT_AND_SERVICE_REQUIREMENTS,
                    PostsDetailMetaKey::SIGNING_TIME,
                    PostsDetailMetaKey::OTHER_REQUIREMENTS,
                ];
            }
            if ($type == 2) {
                $requirement_metas = [
                    PostsDetailMetaKey::QUOTATION_REQUEST,
                    PostsDetailMetaKey::SERVICE_LOCATION,
                    PostsDetailMetaKey::SIGNING_TIME,
                    PostsDetailMetaKey::OTHER_REQUIREMENTS,
                ];
            }
            if ($type == 3) {
                $requirement_metas = [
                    PostsDetailMetaKey::QUOTATION_REQUEST,
                    PostsDetailMetaKey::ACCEPT_OTHER_BRANDS,
                    PostsDetailMetaKey::DELIVERY_TIME,
                    PostsDetailMetaKey::DELIVERY_LOCATION,
                    PostsDetailMetaKey::WARRANT_AND_SERVICE_REQUIREMENTS,
                    PostsDetailMetaKey::SIGNING_TIME,
                ];
            }
            if (isset($requirement_metas)) {
                foreach ($requirement_metas as $i => $item) {
                    $data3['rows'][] = [[
                        'label' => PostsDetailMetaKey::getLabel($item),
                        'value' => $this->getMetasByKey($item),
                        'is_vip' => false,
                        'is_allow_display' => true,
                    ]];
                }
            }
            $table_data[] = $data3;

            $data4 = [
                'label' => 'header',
                'value' => '竞价规则',
                'icon' => 'https://appimg.zycz.cn/store/files/20240515/公告基本信息.png',
                'rows' => [],
            ];
            $rule_info_info_metas = [
                PostsDetailMetaKey::QUOTE_METHOD,
                PostsDetailMetaKey::DEAL_MECHANISM,
                PostsDetailMetaKey::MINIMUM_BIDDERS_REQUIRED,
                PostsDetailMetaKey::MINIMUM_VALID_QUOTATIONS_REQUIRED,
            ];
            foreach ($rule_info_info_metas as $i => $item) {
                $data4['rows'][$i][] = [
                    'label' => PostsDetailMetaKey::getLabel($item),
                    'value' => $this->getMetasByKey($item),
                    'is_vip' => false,
                    'is_allow_display' => true,
                ];
            }
            $table_data[] = $data4;

            $form_data['project_name'] = $this->getMetasByKey(PostsDetailMetaKey::PROJECT_NAME);
            $form_data['project_category'] = $this->getMetasByKey(PostsDetailMetaKey::PROJECT_CATEGORY);
            $form_data['project_type'] = $this->getMetasByKey(PostsDetailMetaKey::PROJECT_TYPE);
            $form_data['bid_method'] = '公开';
            $form_data['bid_start_at'] = $this->published_at;
            $form_data['bid_end_at'] = $this->getMetasByKey(PostsDetailMetaKey::DEADLINE);
            $form_data['publish_unit'] = $this->getMetasByKey(PostsDetailMetaKey::PURCHASING_COMPANY);
            $form_data['allow_repeat_bid'] = '否';
            $form_data['project_country'] = $this->getMetasByKey(PostsDetailMetaKey::POSTING_COMPANY);
            $form_data['project_address'] = $this->getMetasByKey(PostsDetailMetaKey::PURCHASING_ADDRESS);
            $form_data['budget'] = $this->getMetasByKey(PostsDetailMetaKey::BUDGET);
            $form_data['deadline'] = $this->getMetasByKey(PostsDetailMetaKey::DEADLINE);
            $form_data['stage_review'] = !empty($this->getMetasByKey(PostsDetailMetaKey::STAGE_REVIEW)) ? $this->getMetasByKey(PostsDetailMetaKey::STAGE_REVIEW) : [$this->published_at, $this->getMetasByKey(PostsDetailMetaKey::DEADLINE)];

            $form_data['stages'] = $this->getStages($metaValue);

            /// 投标进度
            // $form_data['stages'] = [
            //     ['text' => '需求发布', 'is_active' => true, 'date' => SiteHelper::toUTCTime($this->published_at)],
            //     ['text' => '资料准备', 'is_active' => false, 'date' => isset($metaValue['stage_prepare']) ? $metaValue['stage_prepare'] : '暂无'],
            //     ['text' => '提交投标', 'is_active' => false, 'date' => isset($metaValue['stag_submit']) ? $metaValue['stag_submit'] : '暂无'],
            //     ['text' => '评审过程', 'is_active' => false, 'date' => isset($metaValue['stag_review']) ? $metaValue['stag_review'] : '暂无'],
            //     ['text' => '结果公布', 'is_active' => false, 'date' => isset($metaValue['stag_end']) ? $metaValue['stag_end'] : $this->getMetasByKey(PostsDetailMetaKey::DEADLINE)],
            // ];
        }

        return ['table_data' => isset($table_data) ? $table_data : null, 'form_data' => isset($form_data) ? $form_data : null];
    }

    public function getMetaV2($metaModel)
    {
        $data = $metaModel ? json_decode($metaModel->meta_value, true) : null;
        $form_data = $data && isset($data['form_data']) ? $data['form_data'] : null;
        $table_data = $data && isset($data['table_data']) ? $data['table_data'] : null;
        if (!empty($form_data) && !empty($table_data)) {

            /// 组装公告基本信息
            $first = [
                'label' => 'header',
                'value' => '公告基本信息',
                'icon' => 'https://appimg.zycz.cn/store/files/20240515/公告基本信息.png',
                'rows' => [
                    [['label' => '项目名称', 'value' => isset($form_data['project_name']) ? $form_data['project_name'] : '']],
                    [['label' => '项目分类', 'value' => isset($form_data['project_category']) ? $form_data['project_category'] : '']],
                    [['label' => '招标方式', 'value' => isset($form_data['bid_method']) ? $form_data['bid_method'] : ''], ['label' => '项目类型', 'value' => isset($form_data['project_type']) ? $form_data['project_type'] : '']],
                    [['label' => '竞价公告开始时间', 'value' => isset($form_data['bid_start_at']) ? SiteHelper::toUTCTime($form_data['bid_start_at']) : ''], ['label' => '竞价结束时间', 'value' => isset($form_data['bid_end_at']) ? SiteHelper::toUTCTime($form_data['bid_end_at']) : '']],
                    [['label' => '发包单位', 'value' => isset($form_data['publish_unit']) ? $form_data['publish_unit'] : ''], ['label' => '是否允许多次竞价', 'value' => isset($form_data['allow_repeat_bid']) ? $form_data['allow_repeat_bid'] : '']],
                ],
            ];
            array_unshift($table_data, $first);

            /// 投标进度
            // $form_data['stages'] = [
            //     ['text' => '需求发布', 'is_active' => true, 'date' => SiteHelper::toUTCTime($this->published_at)],
            //     ['text' => '资料准备', 'is_active' => false, 'date' => SiteHelper::toUTCTime($form_data['stage_prepare'])],
            //     ['text' => '提交投标', 'is_active' => false, 'date' => SiteHelper::toUTCTime($form_data['stag_submit'])],
            //     ['text' => '评审过程', 'is_active' => false, 'date' => SiteHelper::toUTCTime($form_data['stag_review'])],
            //     ['text' => '结果公布', 'is_active' => false, 'date' => SiteHelper::toUTCTime($form_data['stag_end'])],
            // ];
            // $now = time();
            // foreach ($form_data['stages'] as &$stage) {
            //     if (strtotime($stage['date']) <= $now) {
            //         $stage['is_active'] = true;
            //     }
            // }

            $form_data['stages'] = $this->getStages($form_data);

            /// 修正数据
            foreach ($table_data as &$table_datum) {
                foreach ($table_datum['rows'] as &$rows) {
                    foreach ($rows as &$rowsItem) {
                        if (!isset($rowsItem['is_vip'])) {
                            $rowsItem['is_vip'] = false;
                            $rowsItem['is_allow_display'] = true;
                        } else {
                            if (($rowsItem['is_vip'] && $this->isVipUser) || !$rowsItem['is_vip']) {
                                $rowsItem['is_allow_display'] = true;
                            } else {
                                $rowsItem['is_allow_display'] = false;
                                $rowsItem['value'] = '';
                            }
                        }
                        // unset($rowsItem['is_vip']);
                    }
                }
            }
        }
        return ['table_data' => $table_data, 'form_data' => $form_data];
    }

    public function getStages($metaValue)
    {
        $deadline = $this->getMetasByKey(PostsDetailMetaKey::DEADLINE);

        $nowTime = time();

        $stage_prepare = isset($metaValue['stage_prepare']) ? $metaValue['stage_prepare'] : [$deadline, $deadline];
        $stage_submit = isset($metaValue['stage_submit']) ? $metaValue['stage_submit'] : [$deadline, $deadline];
        $stage_review = isset($metaValue['stage_review']) ? $metaValue['stage_review'] : [$deadline, $deadline];
        $stage_end = isset($metaValue['stage_end']) ? $metaValue['stage_end'] : [$deadline, $deadline];

        $stages = [
            ['text' => '需求发布', 'is_active' => true, 'date' => $this->published_at],
            ['text' => '资料准备', 'is_active' => false, 'date' => $stage_prepare],
            ['text' => '提交投标', 'is_active' => false, 'date' => $stage_submit],
            ['text' => '评审过程', 'is_active' => false, 'date' => $stage_review],
            ['text' => '结果公布', 'is_active' => false, 'date' => $stage_end],
        ];

        foreach ($stages as $i => &$stage) {
            if ($i != 0) {
                if ($nowTime > strtotime($stage['date'][0]) && $nowTime < strtotime($stage['date'][1])) {
                    foreach ($stages as &$stage1) {
                        $stage1['is_active'] = false;
                    }
                    $stage['is_active'] = true;
                }
            }

            if ($i == 0) {
                $date = date('Y-m-d', strtotime($stage['date']));
                $stage['date'] = $date;
            } else {
                $date1 = date('Y-m-d', strtotime($stage['date'][0]));
                $date2 = date('Y-m-d', strtotime($stage['date'][1]));
                $stage['date'] = "$date1 - $date2";
            }
        }

        return $stages;
    }

    // public function getStages($metaValue)
    // {
    //     $deadline = $this->getMetasByKey(PostsDetailMetaKey::DEADLINE);
    //
    //     $nowTime = time();
    //     $todayDateTime = new \DateTime(date('Y-m-d H:i:s', $nowTime));
    //
    //     $stage_prepare = isset($metaValue['stage_prepare']) ? SiteHelper::toUTCTime($metaValue['stage_prepare']) : $deadline;
    //     $stag_submit = isset($metaValue['stag_submit']) ? SiteHelper::toUTCTime($metaValue['stag_submit']) : $deadline;
    //     $stag_review = isset($metaValue['stag_review']) ? SiteHelper::toUTCTime($metaValue['stag_review']) : $deadline;
    //     $stag_end = isset($metaValue['stag_end']) ? SiteHelper::toUTCTime($metaValue['stag_end']) : $deadline;
    //
    //     $stages = [
    //         ['text' => '需求发布', 'is_active' => true, 'date' => SiteHelper::toUTCTime($this->published_at)],
    //         ['text' => '资料准备', 'is_active' => false, 'date' => $stage_prepare],
    //         ['text' => '提交投标', 'is_active' => false, 'date' => $stag_submit],
    //         ['text' => '评审过程', 'is_active' => false, 'date' => $stag_review],
    //         ['text' => '结果公布', 'is_active' => false, 'date' => $stag_end],
    //     ];
    //
    //     foreach ($stages as $i => $stage) {
    //         $stageDateTime = new \DateTime($stage['date']);
    //         if ($todayDateTime->format('Y-m-d') === $stageDateTime->format('Y-m-d')) {
    //             $stages[0]['is_active'] = false;
    //             $stages[$i]['is_active'] = true;
    //             return $stages;
    //         }
    //     }
    //
    //     return $stages;
    // }

}
