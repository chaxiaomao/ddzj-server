<?php

namespace common\models\c2\entity;

use common\models\c2\query\FeUserQuery;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use yii\web\IdentityInterface;

/**
 * 前端用户身份。
 *
 * @property int $id
 * @property string|null $username
 * @property string|null $auth_key
 * @property string|null $access_token
 * @property string|null $mobile_number
 * @property string|null $avatar
 * @property string|null $wx_avatar
 * @property string|null $display_name
 * @property string|null $wx_openid
 * @property string|null $gzh_openid
 * @property string|null $wx_unionid
 * @property string|null $registered_at
 * @property string|null $registration_ip
 * @property string|null $last_login_at
 * @property string|null $last_login_ip
 * @property int $status
 */
class FeUser extends ActiveRecord implements IdentityInterface
{

    public static function tableName()
    {
        return '{{%fe_user}}';
    }

    public static function find()
    {
        return new FeUserQuery(static::class);
    }

    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'value' => static function () {
                    return date('Y-m-d H:i:s');
                },
            ],
        ];
    }

    public function rules()
    {
        return [
            [['username'], 'required'],
            [['status'], 'integer'],
            [['username', 'display_name', 'mobile_number', 'avatar'], 'string', 'max' => 255],
            [['username'], 'unique'],
        ];
    }

    /** Codex：默认序列化仅公开展示字段。 */
    public function fields()
    {
        return ['id', 'username', 'avatar', 'display_name'];
    }

    /** Codex：协议记录与资料一同保存，作为账号已完善报名资料的标记。 */
    public function hasSignupProfile(): bool
    {
        return $this->policy_consent !== null && $this->policy_consent !== '';
    }

    public static function findIdentity($id)
    {
        return static::find()->active()->andWhere(['id' => $id])->one();
    }

    public static function findIdentityByAccessToken($token, $type = null)
    {
        if (!is_string($token) || $token === '' || strlen($token) > 255) {
            return null;
        }

        $user = static::find()->active()->andWhere(['access_token' => $token])->one();
        return $user && hash_equals((string) $user->access_token, $token) ? $user : null;
    }

    public function getId()
    {
        return $this->getPrimaryKey();
    }

    public function getAuthKey()
    {
        return $this->auth_key;
    }

    public function validateAuthKey($authKey)
    {
        return is_string($authKey) && $this->auth_key !== null && $this->auth_key !== ''
            && hash_equals($this->auth_key, $authKey);
    }
}
