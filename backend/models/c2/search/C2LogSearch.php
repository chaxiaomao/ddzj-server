<?php

namespace backend\models\c2\search;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\c2\entity\C2Log;
use yii\helpers\ArrayHelper;

/**
 * C2LogSearch represents the model behind the search form about `common\models\c2\entity\C2Log`.
 */
class C2LogSearch extends C2Log
{

    public function fields()
    {
        return [
            'id',
            'level',
            'category',
            'log_time' => function() {
                return date('Y-m-d H:i:s', $this->log_time);
            },
            'prefix',
            'message' => function() {
                if ($this->level == 1) {
                    $lines = explode("\n", $this->message);
                    return [$lines[0]];
                }
                preg_match("/'HTTP_X_FORWARDED_FOR' => '([^']+)'/", $this->message, $matches_forwarded_for);
                preg_match("/'HTTP_X_REAL_IP' => '([^']+)'/", $this->message, $matches_real_ip);
                // preg_match("/'REQUEST_URI' => '([^']+)'/", $this->message, $request_uri);
                // preg_match("/'HTTP_HOST' => '([^']+)'/", $this->message, $http_host);

                $http_x_forwarded_for = $matches_forwarded_for[1] ?? null;
                $http_x_real_ip = $matches_real_ip[1] ?? null;
                // $request_uri = $request_uri[1] ?? null;
                // $http_host = $http_host[1] ?? null;

                return [
                    "http_x_forwarded_for: $http_x_forwarded_for",
                    "http_x_real_ip: $http_x_real_ip",
                    // "request_uri: $request_uri",
                    // "http_host: $http_host",
                ];
            },
            'message_origin' => function() {
                return $this->message;
            },
        ];
    }

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['id', 'level'], 'integer'],
            [['category', 'prefix', 'message'], 'safe'],
            [['log_time'], 'number'],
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
            'level' => $this->level,
            'log_time' => $this->log_time,
        ]);

        $query->andFilterWhere(['like', 'category', $this->category])
            ->andFilterWhere(['like', 'prefix', $this->prefix])
            ->andFilterWhere(['like', 'message', $this->message]);

        $query->orderBy(['id' => SORT_DESC]);

        return $dataProvider;
    }
    
    public function getPageParamName($splitor = '-'){
        // $name = "C2LogPage";
        // return \Yii::$app->czaHelper->naming->toSplit($name);
        return 'page';
    }
    
    public function getSortParamName($splitor = '-'){
        $name = "C2LogSort";
        return \Yii::$app->czaHelper->naming->toSplit($name);
    }
}
