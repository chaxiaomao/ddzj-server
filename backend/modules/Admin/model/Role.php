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
use yii\web\ConflictHttpException;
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
        return RbacItemSearch::search($params, Item::TYPE_ROLE, $this->formName(), $this->getSortParamName());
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
        return RbacMutation::run(function ($manager) use ($items) {
            return RbacMutation::changeChildren($manager, $this->name, Item::TYPE_ROLE, $items, true);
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
            return RbacMutation::changeChildren($manager, $this->name, Item::TYPE_ROLE, $items, false);
        });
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


    public static function editOptions($manager, $role): array
    {
        $children = $role ? $manager->getChildren($role->name) : [];
        $options = array_filter($manager->getItems(), static function ($item) use ($role, $manager, $children) {
            return !$role || ($item->name !== $role->name && (isset($children[$item->name]) || $manager->canAddChild($role, $item)));
        });

        return [
            'item' => $role ? AuthItem::rbacSummary($role) : null,
            'options' => array_values(array_map([AuthItem::class, 'rbacSummary'], $options)),
            'children' => array_values(array_map([AuthItem::class, 'rbacSummary'], $children)),
            'revision' => RbacMutation::snapshot(array_keys($children)),
        ];
    }

    public static function replaceChildren($manager, $role, $input, $revision = null): int
    {
        $current = $manager->getChildren($role->name);
        if ($revision !== null && $revision !== RbacMutation::snapshot(array_keys($current))) {
            throw new ConflictHttpException('角色子项已更新，请刷新后重试。');
        }
        $names = RbacMutation::names($input);
        $add = [];
        foreach (array_diff($names, array_keys($current)) as $name) {
            $child = RbacMutation::item($manager, $name);
            if ($child->name === $role->name || !$manager->canAddChild($role, $child)) {
                throw new ConflictHttpException('无法添加「' . $name . '」，此操作会形成循环继承。');
            }
            $add[] = $child;
        }

        foreach (array_diff(array_keys($current), $names) as $name) {
            if (!$manager->removeChild($role, $current[$name])) {
                throw new ConflictHttpException('角色子项已变化，请刷新后重试。');
            }
        }
        foreach ($add as $child) {
            if (!$manager->addChild($role, $child)) {
                throw new ConflictHttpException('无法添加角色子项。');
            }
        }

        return count($names);
    }
}
