<?php

namespace common\models\c2\search;

use yii\base\Model;

/** Codex：校验匹配详情的桌位选择和成员池分页参数。 */
class BlindBoxPartyGroupSearch extends Model
{
    public $id;
    public $group_id;
    public $session_key;
    public $page = 1;

    public function rules()
    {
        return [
            ['id', 'required'],
            [['id', 'group_id'], 'match', 'pattern' => '/\A[1-9][0-9]{0,18}\z/'],
            ['session_key', 'match', 'pattern' => '/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\|(?:[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2})?\z/'],
            ['page', 'integer', 'min' => 1, 'max' => 1000000],
        ];
    }
}
