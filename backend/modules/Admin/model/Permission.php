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

use backend\modules\Admin\components\RbacMutation;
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
class Permission extends AuthItem
{

    public $type = \yii\rbac\Permission::TYPE_PERMISSION;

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
     * @param array $params
     * @return ActiveDataProvider
     */
    public function search($params = [])
    {
        return RbacItemSearch::search($params, Item::TYPE_PERMISSION, $this->formName(), $this->getSortParamName());
    }

    /**
     * @inheritdoc
     */
    protected function createItem($name)
    {
        return $this->manager->createPermission($name);
    }

    public function save($runValidation = true, $attributeNames = null)
    {

        $this->item = new \yii\rbac\Permission();

        return parent::save($runValidation, $attributeNames);
    }

    public function addRoute()
    {
        return RbacMutation::run(function ($manager) {
            $parent = RbacMutation::item($manager, $this->parent, Item::TYPE_PERMISSION);
            $permission = AuthItem::saveDefinition($manager, Item::TYPE_PERMISSION, null, [
                'name' => $this->name, 'description' => $this->description,
            ]);
            RbacMutation::changeChildren($manager, $parent->name, Item::TYPE_PERMISSION, [$permission->name], true);
            return true;
        });
    }

    /**
     * Adds an item as a child of another item.
     * @param array $items
     * @return int
     */
    public function addChildren($items)
    {
        return RbacMutation::run(function ($manager) use ($items) {
            return RbacMutation::changeChildren($manager, $this->name, Item::TYPE_PERMISSION, $items, true);
        });
    }

    /**
     * Remove an item as a child of another item.
     * @param array $items
     * @return int
     */
    public function removeChildren($items)
    {
        return RbacMutation::run(function ($manager) use ($items) {
            return RbacMutation::changeChildren($manager, $this->name, Item::TYPE_PERMISSION, $items, false);
        });
    }

    public function getChildren($id)
    {
        $manager = \Yii::$app->authManager;
        return new ArrayDataProvider([
            'allModels' => $manager->getChildren($id),
        ]);
    }

    public function getPageParamName($splitor = '-')
    {
        // $name = "PermissionModelPage";
        // return \Yii::$app->czaHelper->naming->toSplit($name);
        return 'page';
    }

    public function getSortParamName($splitor = '-')
    {
        $name = "PermissionModelSort";
        return \Yii::$app->czaHelper->naming->toSplit($name);
    }

}