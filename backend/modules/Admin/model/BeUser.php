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
 * @property integer $type
 * @property string $attributeset_id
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
            'type',
            'confirmed_at',
            'registration_ip',
            // 'mobile_number',
            'access_token',
            'blocked_at',
            'last_login_at',
            'created_at',
            'position',
            'status',
            'partner' => function(BeUser $model) {
                return $model->getPartner(['entity_class' => BeUser::className()])->one();
            }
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
            [['type', 'attributeset_id', 'flags', 'created_by', 'updated_by', 'status', 'position', 'partner_id'], 'integer'],
            [['username', 'email'], 'required'],
            ['username', 'unique', 'on' => 'create'],
            ['password', 'required', 'on' => 'create'],
            [['confirmed_at', 'blocked_at', 'last_login_at', 'created_at', 'updated_at', 'password'], 'safe'],
            [['username', 'email', 'access_token', 'password_hash', 'auth_key', 'unconfirmed_email', 'registration_ip', 'last_login_ip', 'open_id'], 'string', 'max' => 255],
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

    public function deletePartnerBelongs()
    {
        $models = PartnerBelongs::find()->where(['entity_class' => BeUser::className(), 'entity_id' => $this->id])->all();
        foreach ($models as $model) {
            $model->delete();
        }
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
        return static::findOne(['id' => $id, 'status' => EntityModelStatus::STATUS_ACTIVE]);
    }

    /**
     * @throws UserException
     */
    public static function findIdentityByAccessToken($token, $type = null)
    {
        //todo jwt or verify expired_at
        $user = static::findOne(['access_token' => $token]);
        if ($user && $user->status == EntityModelStatus::STATUS_ACTIVE) {
            if (strtotime($user->last_login_at) > time() - 60 * 60 * 6) {
                return $user;
            }
            $user->updateAttributes([
                'access_token' => \Yii::$app->security->generateRandomString()
            ]);
        }
        return null;
        // throw new UnauthorizedHttpException(Yii::t('app.c2', 'User invalid, Pleas reconnect.'));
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

    public function getPartner($cond = [])
    {
        return $this->hasOne(Partner::className(), ['id' => 'partner_id'])
            ->viaTable('{{%partner_belongs}}', ['entity_id' => 'id'], function ($query) use ($cond) {
                /* @var $query \yii\db\ActiveQuery */
                $query->andFilterWhere($cond);
                $query->andFilterWhere(['{{%partner_belongs}}.status' => EntityModelStatus::STATUS_ACTIVE]);
                // Yii::info($query->createCommand()->rawSql);
            });
    }
}
