<?php

/*
 * This file is part of the Dektrium project.
 *
 * (c) Dektrium project <http://github.com/dektrium>
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace backend\modules\Admin\model;

use backend\modules\Admin\components\route\Helper;
use yii\base\InvalidParamException;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use yii\db\Expression;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;
use yii\rbac\Item;

/**
 * @author Dmitry Erofeev <dmeroff@gmail.com>
 * @property String name
 * @property integer type
 * @property String description
 * @property String rule_name
 * @property String data
 * @property int created_at
 * @property int updated_at
 */
class AuthItem extends \cza\base\models\ActiveRecord {

    /**
     * @var \yii\rbac\Role|\yii\rbac\Permission
     */
    public $item;

    public $parent;

    /**
     * @inheritdoc
     */
    public static function tableName() {
        return '{{%auth_item}}';
    }

    public function behaviors() {
        return [
            [
                'class' => TimestampBehavior::className(),
                'attributes' => [
                    ActiveRecord::EVENT_BEFORE_INSERT => ['created_at', 'updated_at'],
                    ActiveRecord::EVENT_BEFORE_UPDATE => ['updated_at'],
                ],
                'value' => function () {
                    return time();
                },
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();
        // if ($this->item instanceof Item) {
        //     $this->name        = $this->item->name;
        //     $this->description = $this->item->description;
        //     $this->children    = array_keys($this->manager->getChildren($this->item->name));
        //
        //     try {
        //         if (is_object($this->item->data)) {
        //             $this->dataCannotBeDecoded = true;
        //         } else if ($this->item->data !== null) {
        //             $this->data = Json::encode($this->item->data);
        //         }
        //     } catch (InvalidParamException $e) {
        //         $this->dataCannotBeDecoded = true;
        //     }
        //
        //     if ($this->item->ruleName !== null) {
        //         $this->rule_name = get_class($this->manager->getRule($this->item->ruleName));
        //     }
        // }
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels() {
        return [
            'name' => \Yii::t('app.c2', 'Item Name'),
            'description' => \Yii::t('app.c2', 'Description'),
            'children' => \Yii::t('app.c2', 'Subitems'),
            'rule_name' => \Yii::t('app.c2', 'Rule Name'),
            'data' => \Yii::t('app.c2', 'Data'),
        ];
    }

    /**
     * @inheritdoc
     */
    public function rules() {
        return [
            ['name', 'required'],
            [['name', 'description', 'rule_name'], 'trim'],
            [['parent',], 'safe'],
            ['name', function () {
                    if ($this->manager->getItem($this->name) !== null) {
                        $this->addError('name', \Yii::t('app.c2', 'Auth item with such name already exists'));
                    }
                }, 'when' => function () {
                    return $this->scenario == 'create';
                }],
            // ['children', RbacValidator::className()],
            ['rule_name', function () {
                    $manager = \Yii::$app->authManager;
                    $rule = $manager->getRule($this->rule_name);
                    if (!$rule) {
                        $this->addError('rule_name', \Yii::t('app.c2', 'Rule {0} does not exist', $this->rule_name));
                    }
                }],
            [['description', 'data', 'rule_name'], 'default'],
            ['data', function () {
                    try {
                        Json::decode($this->data);
                    } catch (InvalidParamException $e) {
                        $this->addError('data', \Yii::t('app.c2', 'Data must be type of JSON ({0})', $e->getMessage()));
                    }
                }],
        ];
    }


    public function save($runValidation = true, $attributeNames = null)
    {

        $this->item->name = $this->name;
        $this->item->description = $this->description;
        $this->item->ruleName = $this->rule_name == '' ? null : $this->rule_name;
        $this->item->data = $this->data === null || $this->data === '' ? null : Json::decode($this->data);

        $manager = \Yii::$app->authManager;

        try {
            if ($this->isNewRecord) {
                $manager->add($this->item);
            } else {
                $oldName = $this->oldAttributes['name'];
                $manager->update($oldName, $this->item);
            }
        } catch (\Exception $e) {
            $this->addError('*', $e->getMessage());
        }
        Helper::invalidate();
        return true;
        // return parent::save($runValidation, $attributeNames); // TODO: Change the autogenerated stub
    }

    /**
     * Updated items children.
     */
    protected function updateChildren()
    {
        $children = $this->manager->getChildren($this->name);
        $childrenNames = array_keys($children);

        if (is_array($this->children)) {
            // remove children that
            foreach (array_diff($childrenNames, $this->children) as $item) {
                $this->manager->removeChild($this->item, $children[$item]);
            }
            // add new children
            foreach (array_diff($this->children, $childrenNames) as $item) {
                $this->manager->addChild($this->item, $this->manager->getItem($item));
            }
        } else {
            $this->manager->removeChildren($this->item);
        }
    }

    /**
     * Get items
     * @return array
     */
    public function getItems($id)
    {
        $manager = \Yii::$app->authManager;
        $advanced = true;
        $available = [];
        if ($this->type == Item::TYPE_ROLE) {
            foreach (array_keys($manager->getRoles()) as $name) {
                $available[$name] = 'role';
            }
        }
        foreach (array_keys($manager->getPermissions()) as $name) {
            $available[$name] = $name[0] == '/' || $advanced && $name[0] == '@' ? 'route' : 'permission';
        }

        $assigned = [];
        foreach ($manager->getChildren($id) as $item) {
            $assigned[$item->name] = $item->type == 1 ? 'role' : ($item->name[0] == '/' || $advanced && $item->name[0] == '@'
                ? 'route' : 'permission');
            unset($available[$item->name]);
        }
        unset($available[$this->name]);
        ksort($available);
        ksort($assigned);
        return [
            'available' => $available,
            'assigned' => $assigned,
        ];
    }

    public static function getRoutesMap()
    {
        $data = self::find()->where(['like', 'name', new Expression('"/%"')])
            ->andWhere(['type' => \yii\rbac\Permission::TYPE_PERMISSION])->asArray()->all();
        return ArrayHelper::map($data, 'name', 'name');
    }



}
