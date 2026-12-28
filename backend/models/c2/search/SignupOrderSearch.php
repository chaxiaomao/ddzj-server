<?php

namespace backend\models\c2\search;

use backend\models\c2\entity\SignupOrder;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\web\BadRequestHttpException;

/** Codex：查询实际报名记录，排序始终以订单号打破并列。 */
class SignupOrderSearch extends Model
{
    public $keyword;
    public $party_id;
    public $event_date;
    public $payment_status;
    public $assigned;

    public function rules()
    {
        return [
            ['keyword', 'string', 'max' => 120],
            ['party_id', 'match', 'pattern' => '/\A[1-9][0-9]{0,18}\z/'],
            ['event_date', 'date', 'format' => 'php:Y-m-d'],
            ['payment_status', 'in', 'range' => [SignupOrder::PENDING, SignupOrder::PAID, SignupOrder::CLOSED]],
            ['assigned', 'in', 'range' => ['yes', 'no']],
        ];
    }

    public function search(array $params): ActiveDataProvider
    {
        $this->load($params);
        if (!$this->validate()) {
            $errors = $this->getFirstErrors();
            throw new BadRequestHttpException(reset($errors));
        }
        $keyword = trim((string) $this->keyword);
        $query = SignupOrder::find()->alias('orders')->select([
            'orders.id', 'orders.title', 'orders.party_id', 'orders.user_id', 'orders.event_date', 'orders.starts_at',
            'orders.table_type', 'orders.quantity', 'orders.total_fen', 'orders.payment_status', 'orders.table_no',
            'orders.checked_in_at', 'orders.created_at',
        ])->joinWith('signupUser users', false)
            ->with(['signupUser' => static function ($query) { $query->select(['id', 'display_name']); }])
            ->where(['orders.status' => 1])
            ->andFilterWhere(['orders.party_id' => $this->party_id, 'orders.event_date' => $this->event_date,
                'orders.payment_status' => $this->payment_status])
            ->andFilterWhere(['or', ['like', 'orders.id', $keyword], ['like', 'orders.title', $keyword], ['like', 'users.display_name', $keyword]]);
        if ($this->assigned === 'yes') {
            $query->andWhere(['<>', 'orders.table_no', '']);
        } elseif ($this->assigned === 'no') {
            $query->andWhere(['or', ['orders.table_no' => null], ['orders.table_no' => '']]);
        }
        $sort = [];
        foreach (['id', 'event_date', 'quantity', 'total_fen', 'created_at'] as $field) {
            $sort[$field] = [
                'asc' => ["orders.$field" => SORT_ASC] + ['orders.id' => SORT_ASC],
                'desc' => ["orders.$field" => SORT_DESC] + ['orders.id' => SORT_DESC],
            ];
        }
        return new ActiveDataProvider([
            'query' => $query,
            'sort' => ['params' => $params, 'defaultOrder' => ['created_at' => SORT_DESC], 'attributes' => $sort],
            'pagination' => ['params' => $params, 'pageSizeParam' => 'pageSize', 'defaultPageSize' => 20, 'pageSizeLimit' => [1, 50]],
        ]);
    }
}
