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
use Yii;
use yii\data\ActiveDataProvider;
use yii\data\ArrayDataProvider;
use yii\db\Expression;
use yii\db\Query;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;
use yii\rbac\Item;

/**
 * @author Dmitry Erofeev <dmeroff@gmail.com>
 */
class Role extends AuthItem
{

    public $type = \yii\rbac\Role::TYPE_ROLE;

    /**
     * @inheritdoc
     */
    public function getUnassignedItems()
    {
        return ArrayHelper::map($this->manager->getItems(Item::TYPE_PERMISSION, $this->item !== null ? [$this->item->name] : []), 'name', function ($item) {
            return empty($item->description) ? $item->name : $item->name . ' (' . $item->description . ')';
        });
    }

    /**
     * @param  array $params
     * @return ActiveDataProvider
     */
    public function search($params = [])
    {
        // $items = array_filter(Yii::$app->authManager->getPermissions(), function ($item) {
        //     // $isPermission = 2 == Item::TYPE_PERMISSION;
        //     return Item::TYPE_PERMISSION xor strncmp($item->name, '/', 1) === 0;
        // });

        $query = AuthItem::find();

        // $query = (new Query)->select(['name', 'description', 'rule_name'])
        //     ->where(['not like', 'name', new Expression('"/%"')])
        //     ->andWhere(['type' => Item::TYPE_PERMISSION])
        //     ->from($this->manager->itemTable);

        // $query->where(['not like', 'name', new Expression('"/%"')])
        //     ->andWhere(['type' => $this->type]);

        $query->where(['type' => $this->type]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'sortParam' => $this->getSortParamName(),
            ],
            'pagination' => [
                'pageParam' => $this->getPageParamName(),
                'pageSize' => isset($params['pageSize']) ? $params['pageSize'] : 10,
            ],
            // 'allModels' => $query->all(),
        ]);


        if ($this->load($params) && $this->validate()) {
            $query->andFilterWhere(['like', 'name', $this->name])
                ->andFilterWhere(['like', 'description', $this->description])
                ->andFilterWhere(['like', 'rule_name', $this->rule_name]);
        }

        return $dataProvider;

    }

    /**
     * @inheritdoc
     */
    protected function createItem($name)
    {
        return $this->manager->createRole($name);
    }

    public function save($runValidation = true, $attributeNames = null)
    {

        $this->item = new \yii\rbac\Role();

        return parent::save($runValidation, $attributeNames);
    }

    /**
     * Adds an item as a child of another item.
     * @param array $items
     * @return int
     */
    public function addChildren($items)
    {
        $manager = \Yii::$app->authManager;

        $success = 0;
        $item = $manager->getRole($this->name);

        /// adapter for bulma
        $manager->removeChildren($item);

        foreach ($items as $name) {
            $child = $manager->getPermission($name);
            if ($this->type == Item::TYPE_ROLE && $child === null) {
                $child = $manager->getRole($name);
            }
            try {
                $manager->addChild($item, $child);
                $success++;
            } catch (\Exception $exc) {
                \Yii::error($exc->getMessage(), __METHOD__);
            }
        }
        if ($success > 0) {
            Helper::invalidate();
        }

        return $success;
    }

    /**
     * Remove an item as a child of another item.
     * @param array $items
     * @return int
     */
    public function removeChildren($items)
    {
        $manager = \Yii::$app->authManager;
        $role = $manager->getRole($this->name);
        $success = 0;
        foreach ($items as $name) {
            $child = $manager->getPermission($name);
            if ($this->type == Item::TYPE_ROLE && $child === null) {
                $child = $manager->getRole($name);
            }
            try {
                $manager->removeChild($role, $child);
                $success++;
            } catch (\Exception $exc) {
                Yii::error($exc->getMessage(), __METHOD__);
            }
        }
        if ($success > 0) {
            Helper::invalidate();
        }
        return $success;
    }

    public function getPageParamName($splitor = '-'){
        // $name = "RoleModelPage";
        // return \Yii::$app->czaHelper->naming->toSplit($name);
        return 'page';
    }

    public function getSortParamName($splitor = '-'){
        $name = "RoleModelSort";
        return \Yii::$app->czaHelper->naming->toSplit($name);
    }

}