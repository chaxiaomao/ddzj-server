<?php

namespace backend\models\c2\search;

use backend\models\c2\entity\BlindBoxParty;
use yii\data\ActiveDataProvider;
use yii\web\BadRequestHttpException;

/** Codex：提供管理端的筛选、稳定排序和服务端分页。 */
class BlindBoxPartySearch extends \common\models\c2\search\BlindBoxPartySearch
{
    public $keyword;

    public function rules()
    {
        return [
            ['keyword', 'string', 'max' => 120],
            ['city_code', 'match', 'pattern' => '/\A[0-9]{6}\z/'],
            ['kind', 'in', 'range' => BlindBoxParty::kinds()],
            ['status', 'in', 'range' => [0, 1]],
        ];
    }

    public function search($params)
    {
        $this->load($params);
        if (!$this->validate()) {
            $errors = $this->getFirstErrors();
            throw new BadRequestHttpException(reset($errors));
        }

        $query = BlindBoxParty::available()->select([
            'id', 'title', 'city_code', 'city_name', 'kind', 'starts_at',
            'fee_fen', 'capacity', 'enrolled_count', 'status', 'updated_at', 'match_completed_at',
        ])->andFilterWhere(['like', 'title', trim((string) $this->keyword)])
            ->andFilterWhere(['city_code' => $this->city_code, 'kind' => $this->kind, 'status' => $this->status]);

        return new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'params' => $params,
                'defaultOrder' => ['id' => SORT_DESC],
                'attributes' => [
                    'id',
                    'title' => ['asc' => ['title' => SORT_ASC, 'id' => SORT_ASC], 'desc' => ['title' => SORT_DESC, 'id' => SORT_DESC]],
                    'starts_at' => ['asc' => ['starts_at' => SORT_ASC, 'id' => SORT_ASC], 'desc' => ['starts_at' => SORT_DESC, 'id' => SORT_DESC]],
                    'fee_fen' => ['asc' => ['fee_fen' => SORT_ASC, 'id' => SORT_ASC], 'desc' => ['fee_fen' => SORT_DESC, 'id' => SORT_DESC]],
                    'updated_at' => ['asc' => ['updated_at' => SORT_ASC, 'id' => SORT_ASC], 'desc' => ['updated_at' => SORT_DESC, 'id' => SORT_DESC]],
                ],
            ],
            'pagination' => [
                'params' => $params,
                'pageSizeParam' => 'pageSize',
                'defaultPageSize' => 20,
                'pageSizeLimit' => [1, 50],
            ],
        ]);
    }
}
