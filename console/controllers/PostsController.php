<?php

namespace console\controllers;

use common\helpers\SiteHelper;
use common\models\c2\entity\Engineering;
use common\models\c2\entity\Posts;
use common\models\c2\entity\Project;
use common\models\c2\entity\VipOrder;
use common\models\c2\search\EngineeringSearch;
use common\models\c2\statics\PayOrderState;
use common\models\c2\statics\PostsDetailMetaKey;
use common\models\c2\statics\TaxonomyType;
use Yii;
use yii\console\Controller;
use yii\db\Query;

class PostsController extends Controller
{

    public function actionClear()
    {
        $query = Posts::find();
        $query->alias('a');
        $query->select('a.id,a.position');
        $query->joinWith([
            'terms' => function (\yii\db\ActiveQuery $q) {
                $q->andWhere([
                    // 'slug' => $this->slug,
                    'taxonomy' => TaxonomyType::ENGINEERING_TYPE,
                ]);
            }
        ]);

        $nowTime = time();
        foreach ($query->each() as $item) {
            /** @var $item Posts */

            if ($item->position == 0) {
                $item->removeAllImages();
                print_r($item->id." deleted");
                print_r("\n\r");
                continue;
            }

            $endDatetime = date('Y-m-d H:i:s', $item->position);
            $endTime = date('Y-m-d 23:59:59', strtotime($endDatetime . ' + 3 days'));

            $endTime = strtotime($endTime);
            if ($nowTime > $endTime) {
                $item->removeAllImages();
                print_r($item->id." deleted");
                print_r("\n\r");
            }
        }
    }

    public function actionSort()
    {
        $query = Engineering::find();
        $query->joinWith([
            'terms' => function (\yii\db\ActiveQuery $q) {
                $q->andWhere([
                    // 'slug' => $this->slug,
                    'taxonomy' => TaxonomyType::ENGINEERING_TYPE,
                ]);
            }
        ]);
        $nowTime = time();

        // $models = $query->all();
        // $sortModels = [];
        foreach ($query->each() as $model) {
            $deadline = $model->getMetasByKey(PostsDetailMetaKey::DEADLINE);
            $deadline = strtotime($deadline);
            if ($nowTime > $deadline) {
                /** @var $model Posts */
                $model->updateAttributes(['position' => 0]);
            } else {
                $model->updateAttributes(['position' => $deadline]);
                // $sortModels[] = [
                //     'model' => $model,
                //     'position' => $deadline,
                //     // 'deadline' => $deadline1,
                // ];
            }
        }

        // 自定义排序函数
        // usort($sortModels, function ($a, $b) {
        //     return $a['position'] - $b['position'];
        // });

        // 更新 position 的值
        // $newPosition = 1999999999;
        // foreach ($sortModels as $sortModel) {
        //     // print_r($sortModel);return;
        //
        //     /** @var $model Posts */
        //     // $model = $sortModel['model'];
        //     $sortModel['model']->updateAttributes(['position' => $newPosition - $sortModel['position']]);
        // }
    }
}