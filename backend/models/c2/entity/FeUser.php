<?php

namespace backend\models\c2\entity;

use common\models\c2\entity\PartnerBelongs;
use cza\base\models\statics\EntityModelStatus;
use Yii;

class FeUser extends \common\models\c2\entity\FeUser
{
    public const ADMIN_FIELDS = [
        'id', 'username', 'display_name', 'mobile_number', 'avatar', 'status', 'registered_at', 'last_login_at',
    ];

    public const EDITABLE_FIELDS = ['username', 'display_name', 'status'];

    public function rules()
    {
        return array_merge(parent::rules(), [
            ['status', 'in', 'range' => [EntityModelStatus::STATUS_ACTIVE, EntityModelStatus::STATUS_INACTIVE], 'skipOnEmpty' => false],
        ]);
    }

    public function fields()
    {
        return self::ADMIN_FIELDS;
    }

    /** Codex：只保存后台可维护的字段，停用时使旧登录令牌失效。 */
    public function saveAdminChanges(array $values): bool
    {
        foreach ($values as $field => $value) {
            $this->$field = is_string($value) ? trim($value) : $value;
        }
        $attributes = array_keys($values);
        if (!$this->validate($attributes)) {
            return false;
        }

        if (array_key_exists('status', $values) && (int) $this->status !== (int) $this->getOldAttribute('status')
            && (int) $this->status === EntityModelStatus::STATUS_INACTIVE) {
            $this->access_token = null;
            $attributes[] = 'access_token';
        }

        $attributes[] = 'updated_at';
        return $this->save(false, $attributes);
    }

}
