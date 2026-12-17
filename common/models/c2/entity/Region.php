<?php

namespace common\models\c2\entity;

use frontend\models\c2\search\v1\CompanySearch;
use Yii;
use yii\data\ActiveDataProvider;
use yii\helpers\ArrayHelper;

/**
 * This is the model class for table "{{%region}}".
 *
 * @property integer $id
 * @property integer $type
 * @property string $code
 * @property string $label
 * @property integer $status
 * @property integer $position
 * @property string $created_at
 * @property string $updated_at
 */
class Region extends \cza\base\models\ActiveRecord
{
    /**
     * @inheritdoc
     */
    public static function tableName()
    {
        return '{{%region}}';
    }

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['type', 'status', 'position'], 'integer'],
            [['created_at', 'updated_at'], 'safe'],
            [['code', 'label'], 'string', 'max' => 255],
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('app.c2', 'ID'),
            'type' => Yii::t('app.c2', 'Type'),
            'code' => Yii::t('app.c2', 'Code'),
            'label' => Yii::t('app.c2', 'Label'),
            'status' => Yii::t('app.c2', 'Status'),
            'position' => Yii::t('app.c2', 'Position'),
            'created_at' => Yii::t('app.c2', 'Created At'),
            'updated_at' => Yii::t('app.c2', 'Updated At'),
        ];
    }

    /**
     * @inheritdoc
     * @return \common\models\c2\query\Region the active query used by this AR class.
     */
    public static function find()
    {
        return new \common\models\c2\query\Region(get_called_class());
    }
    
    /**
    * setup default values
    **/
    public function loadDefaultValues($skipIfSet = true) {
        parent::loadDefaultValues($skipIfSet);
    }

    public static function getCountriesMap() {
        $regions = Region::find()
            // ->where(['type' => RegionType::TYPE_COUNTRY])
            // ->andFilterWhere(['not', ['id' => 3469]])
            ->where(['in', 'code', ['Kazakhstan', 'Uzbekistan', 'Turkmenistan', 'Kyrgyzstan', 'Tajikistan']])
            ->orderBy('position asc')
            ->asArray()
            ->all();
        $countries = [];
        foreach ($regions as $region) {
            $countries[$region['id']] = $region['code'];
        }
        return $countries;
    }

    public static function getTodayUpdateByCountry() {

        $countries = self::getCountriesMap();
        $data = Posts::find()
            ->select('id,post_title,country_id')
            ->where(['in', 'country_id', array_keys($countries)])
            ->andFilterWhere(['between', 'published_at', date('Y-m-d 00:00:00', time()), date('Y-m-d 23:59:59', time())])
            ->orderBy(['id' => SORT_DESC])
            ->asArray()
            ->all();
        // ;
        // print_r($data->);
        $todayUpdateData = [];
        foreach ($countries as $id => $country) {
            $todayUpdateData[$country] = [
                'id' => $id,
                'list' => [],
            ];
            foreach ($data as $datum) {
                if ($datum['country_id'] == $id) {
                    $todayUpdateData[$country]['list'][] = $datum;
                }
            }
        }
        return $todayUpdateData;
    }

    public static function getCompaniesByCountry()
    {

        $countries = self::getCountriesMap();
        $data = [];
        foreach ($countries as $id => $country) {
            $query = CompanySearch::find();
            $dataProvider = new ActiveDataProvider([
                'query' => $query,
                'pagination' => [
                    'pageSize' => 4,
                ],
            ]);
            $query->andFilterWhere(['country_id' => $id]);
            $query->orderBy(['id' => SORT_DESC]);
            // $query->asArray()->all();
            // $dataProvider->getModels();
            $data = ArrayHelper::merge($data, $dataProvider->getModels());
        }
        // Yii::info($data);
        $companyData = [];
        foreach ($data as $datum) {
            foreach ($countries as $id => $country) {
                if ($datum['country_id'] == $id) {
                    $companyData[$country][] = $datum;
                }
            }
        }
        return $companyData;
    }

    public static function getHomeMenu($is_mobile = false) {
        $menu = [];

        $regins = Region::find()
            // ->where(['type' => RegionType::TYPE_COUNTRY])
            // ->andFilterWhere(['not', ['id' => 3469]])
            ->where(['in', 'code', ['Kazakhstan', 'Uzbekistan', 'Turkmenistan', 'Kyrgyzstan', 'Tajikistan']])
            ->orderBy('position asc')
            ->asArray()->all();

//        $images = [
//            'Uzbekistan' => FRONTEND_BASE_URL . '/images/wuzibiekesitan.png',
//            'Kazakhstan' => FRONTEND_BASE_URL . '/images/hasakesitan.png',
//            'Turkmenistan' => FRONTEND_BASE_URL . '/images/tukumansitan.png',
//            'Kyrgyzstan' => FRONTEND_BASE_URL . '/images/jierjisisitan.png',
//            'Tajikistan' => FRONTEND_BASE_URL . '/images/tajikesitan.png',
//        ];

        if ($is_mobile) {
            $images = [
                'Uzbekistan' => YZJS_URL . '/images/wuzibiekesitan_mobile.png',
                'Kazakhstan' => YZJS_URL . '/images/hasakesitan_mobile.png',
                'Turkmenistan' => YZJS_URL . '/images/tukumansitan_mobile.png',
                'Kyrgyzstan' => YZJS_URL . '/images/jierjisisitan_mobile.png',
                'Tajikistan' => YZJS_URL . '/images/tajikesitan_mobile.png',
            ];
        } else {
            $images = [
                'Uzbekistan' => YZJS_URL . '/images/wuzibiekesitan.png',
                'Kazakhstan' => YZJS_URL . '/images/hasakesitan.png',
                'Turkmenistan' => YZJS_URL . '/images/tukumansitan.png',
                'Kyrgyzstan' => YZJS_URL . '/images/jierjisisitan.png',
                'Tajikistan' => YZJS_URL . '/images/tajikesitan.png',
            ];
        }

        $images_next = [
            'Uzbekistan' => '/imgs/home/乌兹别克斯坦@2x.png',
            'Kazakhstan' => '/imgs/home/哈萨克斯坦@2x.png',
            'Turkmenistan' => '/imgs/home/土库曼斯坦@2x.png',
            'Kyrgyzstan' => '/imgs/home/吉尔吉斯斯坦@2x.png',
            'Tajikistan' => '/imgs/home/塔吉克斯坦@2x.png',
        ];

        $images_next_eng = [
            'Uzbekistan' => '/imgs/home/Uzbekistan.svg',
            'Kazakhstan' => '/imgs/home/Kazakhstan.svg',
            'Turkmenistan' => '/imgs/home/Turkmenistan.svg',
            'Kyrgyzstan' => '/imgs/home/Kyrgyzstan.svg',
            'Tajikistan' => '/imgs/home/Tajikistan.svg',
        ];

        $lang = [
            'Uzbekistan' => Yii::t('app.c2', 'Uzbekistan'),
            'Kazakhstan' => Yii::t('app.c2', 'Kazakhstan'),
            'Turkmenistan' => Yii::t('app.c2', 'Turkmenistan'),
            'Kyrgyzstan' => Yii::t('app.c2', 'Kyrgyzstan'),
            'Tajikistan' => Yii::t('app.c2', 'Tajikistan'),
        ];

        foreach ($regins as $regin) {
            $menu[] = [
                'country_id' => $regin['id'],
                'name' => !$is_mobile ? $lang[$regin['code']] : mb_substr($lang[$regin['code']], 0, -2),
//                'name' => $lang[$regin['code']],
                'name_next'=> $regin['code'],
                'images' => $images[$regin['code']],
                'images_next' => [
                    'img1' => $images_next[$regin['code']],
                    'img2' => $images_next_eng[$regin['code']],
                ],
            ];
        }

        if (!$is_mobile) {
            $menu[] = [
                'country_id' => 0,
                'name' => Yii::t('app.c2', 'Other Country'),
                'images' => YZJS_URL . '/images/lianheguo.png' ,
                'name_next'=> 'Other countries',
                'images_next' => [
                    'img1' => '/imgs/home/其他国家@2x.png',
                    'img2' => '/imgs/home/other.svg',
                ],
            ];
        }

        return $menu;
    }

}
