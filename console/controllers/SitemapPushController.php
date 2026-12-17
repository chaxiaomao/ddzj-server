<?php

namespace console\controllers;

use common\models\c2\entity\Posts;

class SitemapPushController extends \yii\console\Controller
{

    public function actionDatazz()
    {
        $models = Posts::find()
            ->select(['id', 'post_title', 'published_at', 'updated_at'])
            // ->where(['status' => EntityModelStatus::STATUS_ACTIVE])
            ->orderBy(['published_at' => SORT_DESC])->all();

        $urls = array(

        );

        foreach ($models as $model) {
            /** @var $model Posts */
            $urls[] = $model->getPostsUrl();
        }
        $api = 'http://data.zz.baidu.com/urls?site=https://www.yzjs.com&token=vGeVjjHL9VUNxNWY';
        $ch = curl_init();
        $options =  array(
            CURLOPT_URL => $api,
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS => implode("\n", $urls),
            CURLOPT_HTTPHEADER => array('Content-Type: text/plain'),
        );
        curl_setopt_array($ch, $options);
        $result = curl_exec($ch);
        echo $result;
    }
}