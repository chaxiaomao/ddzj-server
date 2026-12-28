<?php

namespace backend\modules\Admin\model;

use common\models\c2\entity\Partner;
use common\models\c2\entity\PartnerBelongs;
use cza\base\models\statics\EntityModelStatus;
use Yii;
use yii\base\UserException;
use yii\db\Query;
use yii\helpers\ArrayHelper;
use yii\web\IdentityInterface;
use yii\web\UnauthorizedHttpException;

/**
 * This is the model class for table "{{%be_user}}".
 *
 * @property integer $id
 * @property string $username
 * @property string $email
 * @property string $mobile_number;
 * @property string $password_hash
 * @property string $auth_key
 * @property string $access_token
 * @property string $confirmed_at
 * @property string $unconfirmed_email
 * @property string $blocked_at
 * @property string $registration_ip
 * @property integer $flags
 * @property string $last_login_at
 * @property string $last_login_ip
 * @property string $open_id
 * @property string $created_by
 * @property string $updated_by
 * @property integer $status
 * @property integer $position
 * @property string $created_at
 * @property string $updated_at
 */
class BeUser extends \cza\base\models\ActiveRecord implements IdentityInterface
{

    use \cza\base\models\ModelTrait;

    public $password;
    public $partner_id;

    public function fields()
    {
        return [
            'id',
            'username',
            'email',
            'confirmed_at',
            'registration_ip',
            // 'mobile_number',
            'access_token',
            'blocked_at',
            'last_login_at',
            'created_at',
            'position',
            'status',
        ];
    }

    /**
     * @inheritdoc
     */
    public static function tableName()
    {
        return '{{%be_user}}';
    }

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [[  'created_by', 'updated_by', 'status', 'position', 'partner_id'], 'integer'],
            [['username', 'email'], 'required'],
            ['username', 'unique', 'on' => 'create'],
            ['password', 'required', 'on' => 'create'],
            [['confirmed_at', 'blocked_at', 'last_login_at', 'created_at', 'updated_at', 'password'], 'safe'],
            [['username', 'email', 'access_token', 'password_hash', 'auth_key', 'unconfirmed_email', 'registration_ip', 'last_login_ip', ], 'string', 'max' => 255],
            //mobileNumber rules
            // 'moblieNumberLength' => ['mobile_number', 'match', 'pattern' => '/^1[0-9]{10}$/', 'message' => \Yii::t('app.c2', 'Must be mobile number'), 'on' => ['register', 'create', 'update']],
        ];
    }

    public function block()
    {
        return (bool)$this->updateAttributes([
            'blocked_at' => date('Y-m-d H:i:s'),
            'auth_key' => \Yii::$app->security->generateRandomString(),
        ]);
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('app.c2', 'ID'),
            'type' => Yii::t('app.c2', 'Type'),
            'attributeset_id' => Yii::t('app.c2', 'Attributeset ID'),
            'username' => Yii::t('app.c2', 'Username'),
            'email' => Yii::t('app.c2', 'Email'),
            'password' => Yii::t('app.c2', 'Password'),
            'password_hash' => Yii::t('app.c2', 'Password Hash'),
            'auth_key' => Yii::t('app.c2', 'Auth Key'),
            'confirmed_at' => Yii::t('app.c2', 'Confirmed At'),
            'unconfirmed_email' => Yii::t('app.c2', 'Unconfirmed Email'),
            'blocked_at' => Yii::t('app.c2', 'Blocked At'),
            'registration_ip' => Yii::t('app.c2', 'Registration Ip'),
            'flags' => Yii::t('app.c2', 'Flags'),
            'access_token' => Yii::t('app.c2', 'Access Token'),
            'last_login_at' => Yii::t('app.c2', 'Last Login At'),
            'last_login_ip' => Yii::t('app.c2', 'Last Login Ip'),
            'open_id' => Yii::t('app.c2', 'Open ID'),
            'created_by' => Yii::t('app.c2', 'Created By'),
            'updated_by' => Yii::t('app.c2', 'Updated By'),
            'status' => Yii::t('app.c2', 'Status'),
            'position' => Yii::t('app.c2', 'Position'),
            'created_at' => Yii::t('app.c2', 'Created At'),
            'updated_at' => Yii::t('app.c2', 'Updated At'),
            'mobile_number' => Yii::t('app.c2', 'Mobile Number')
        ];
    }

    public function scenarios()
    {
        $scenarios = parent::scenarios();
        return ArrayHelper::merge($scenarios, [
            'register' => ['password'],
            'create' => ['password'],
            // 'update' => [''],
        ]);
    }

    /** @inheritdoc
     * @throws \yii\base\Exception
     */
    public function beforeSave($insert)
    {
        if ($insert) {
            $this->setAttribute('auth_key', \Yii::$app->security->generateRandomString());
            $this->setAttribute('registration_ip', \Yii::$app->request->userIP);
            $this->setAttribute('access_token', \Yii::$app->security->generateRandomString());
        }

        if (!empty($this->password)) {
            $this->setAttribute('password_hash', Yii::$app->security->generatePasswordHash($this->password));
        }

        return parent::beforeSave($insert);
    }

    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes); // TODO: Change the autogenerated stub
    }

    /**
     * @inheritdoc
     * @return BeUserQuery the active query used by this AR class.
     */
    public static function find()
    {
        return new BeUserQuery(get_called_class());
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getProfile()
    {
        return $this->hasOne(BeUserProfile::className(), ['user_id' => 'id'])->from(BeUserProfile::tableName() . ' AS profile');
    }

    /**
     * @return user roles
     */
    public function getRoles()
    {
        return $this->hasMany(Assignment::className(), ['user_id' => 'id'])->from(Assignment::tableName() . ' AS role');
    }

    /**
     * @return user roles from userid
     */
    public function getRulesByUserID($userid)
    {
        return Yii::$app->authManager->getRolesByUser($userid);
    }


    /**
     * return a format data array for select2 ajax response
     * @param type $keyField
     * @param type $valField
     * @param type $condition
     * @return array
     */
    public static function getOptionsListCallable($keyField, $valField, $condition = '', $params = [])
    {
        $params = ArrayHelper::merge(['limit' => 10], $params);
        $class = static::className();
        $items = [];
        $models = $class::find()->andWhere($condition)->limit($params['limit'])->all();
        foreach ($models as $model) {
            $items[] = [
                $keyField => $model->$keyField,
                $valField => $model->$valField,
                'text' => $model->$valField,
            ];
        }
        return $items;
    }

    public function getFullName()
    {
        if (!isset($this->_data['fullname'])) {
            $this->_data['fullname'] = is_null($this->profile) ? "" : $this->profile->getMemberName();
        }
        return $this->_data['fullname'];
    }

    /**
     * @return html roles for roles column in admin index
     */
    public function getRolesHTML()
    {
        $query = new Query;
        $query->select('item_name')
            ->from('{{%auth_assignment}}')
            ->where('user_id=' . $this->id);
        $command = $query->createCommand();
        $roles = $command->queryAll();

        return $roles;
    }


    public function beforeDelete()
    {
        Yii::$app->authManager->revokeAll($this->id);
        $this->unlinkAll('profile', true);
        $this->deletePartnerBelongs();
        return parent::beforeDelete();
    }

    /**
     * @inheritdoc
     */
    public static function findByUsername($username)
    {
        return static::findOne(['username' => $username]);

    }

    /**
     * @inheritdoc
     */
    public static function findIdentity($id)
    {
        return static::findOne(['id' => $id, 'status' => EntityModelStatus::STATUS_ACTIVE, 'blocked_at' => null]);
    }

    /**
     * @throws UserException
     */
    public static function findIdentityByAccessToken($token, $type = null)
    {
        if (!is_string($token) || $token === '') {
            return null;
        }
        $user = static::findOne(['access_token' => $token, 'status' => EntityModelStatus::STATUS_ACTIVE, 'blocked_at' => null]);
        if ($user && strtotime($user->last_login_at) > time() - 60 * 60 * 6) {
            return $user;
        }
        if ($user) {
            static::updateAll(['access_token' => Yii::$app->security->generateRandomString()], ['id' => $user->id, 'access_token' => $token]);
        }
        return null;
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
        return $this->getAuthKey() === $authKey;
    }

    public function validatePassword($password)
    {
        return Yii::$app->security->validatePassword($password, $this->password_hash);
    }


    public const ADMIN_FIELDS = ['id', 'username', 'email', 'status', 'blocked_at', 'last_login_at', 'created_at'];

    public function adminFields(): array
    {
        return $this->getAttributes(self::ADMIN_FIELDS);
    }

    public function saveAdminProfile(array $values): bool
    {
        $username = isset($values['username']) && is_string($values['username']) ? trim($values['username']) : '';
        $email = isset($values['email']) && is_string($values['email']) ? trim($values['email']) : '';
        if ($username === '' || mb_strlen($username) > 255) {
            $this->addError('username', '请填写有效的用户名。');
        } elseif (static::find()->where(['username' => $username])->andWhere(['<>', 'id', $this->id])->exists()) {
            $this->addError('username', '用户名已被使用。');
        }
        if (mb_strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->addError('email', '请填写有效的邮箱。');
        }

        $password = $values['password'] ?? '';
        if (array_key_exists('password', $values) && (!is_string($values['password'])
            || ($password !== '' && (mb_strlen($password) < 8 || strlen($password) > 72 || strpos($password, "\0") !== false)))) {
            $this->addError('password', '新密码至少 8 个字符且最多 72 个 UTF-8 字节。');
        }
        $status = $values['status'] ?? null;
        $validStatuses = [EntityModelStatus::STATUS_ACTIVE, EntityModelStatus::STATUS_INACTIVE];
        if (array_key_exists('status', $values) && !in_array($status, array_merge($validStatuses, array_map('strval', $validStatuses)), true)) {
            $this->addError('status', '请选择有效的账号状态。');
        }
        if ($this->hasErrors()) {
            return false;
        }

        $this->username = $username;
        $this->email = $email;
        $attributes = ['username', 'email', 'updated_at'];
        $revokeSession = false;
        if ($password !== '') {
            $this->password_hash = Yii::$app->security->generatePasswordHash($password);
            $attributes[] = 'password_hash';
            $revokeSession = true;
        }
        $status = $status === null ? null : (int) $status;
        if ($status !== null && ($status !== (int) $this->status || ($status === EntityModelStatus::STATUS_ACTIVE && $this->blocked_at !== null))) {
            $this->status = $status;
            $this->blocked_at = $status === EntityModelStatus::STATUS_ACTIVE ? null : date('Y-m-d H:i:s');
            $attributes[] = 'status';
            $attributes[] = 'blocked_at';
            $revokeSession = true;
        }
        if ($revokeSession) {
            $this->access_token = Yii::$app->security->generateRandomString();
            $this->auth_key = Yii::$app->security->generateRandomString();
            $attributes[] = 'access_token';
            $attributes[] = 'auth_key';
        }

        try {
            return $this->save(false, $attributes);
        } catch (\yii\db\IntegrityException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) !== 1062) {
                throw $error;
            }
            $this->addError('username', '用户名或邮箱已被使用。');
            return false;
        }
    }
}
