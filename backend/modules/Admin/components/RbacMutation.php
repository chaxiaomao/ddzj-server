<?php

namespace backend\modules\Admin\components;

use backend\modules\Admin\components\route\Helper;
use backend\modules\Admin\model\BeUser;
use cza\base\models\statics\EntityModelStatus;
use Yii;
use yii\db\Query;
use yii\mutex\MysqlMutex;
use yii\web\BadRequestHttpException;
use yii\web\ConflictHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

/** Serializes RBAC mutations and checks the resulting authorization graph before commit. */
final class RbacMutation
{
    public static function canManage(): bool
    {
        return Yii::$app->user->can('/*', [], false);
    }

    public static function run(callable $operation, bool $console = false)
    {
        $manager = Yii::$app->authManager;
        $lock = new MysqlMutex(['db' => $manager->db]);
        $key = 'admin-rbac:' . $manager->itemTable;
        if (!$lock->acquire($key, 5)) {
            throw new ConflictHttpException('权限正在更新，请稍后重试。');
        }

        try {
            $manager->invalidateCache();
            $result = $manager->db->transaction(function () use ($operation, $manager, $console) {
                if (!$console && !self::canManage()) {
                    throw new ForbiddenHttpException('当前账号没有全局授权管理权限。');
                }

                $result = $operation($manager);
                $manager->invalidateCache();
                if (!$console) {
                    self::requireGlobalAdmin($manager);
                }
                return $result;
            });
            return $result;
        } finally {
            try {
                $manager->invalidateCache();
                Helper::invalidate();
            } finally {
                $lock->release($key);
            }
        }
    }

    private static function requireGlobalAdmin($manager): void
    {
        $ids = (new Query())->select('user_id')->distinct()->from($manager->assignmentTable)->column($manager->db);
        $admins = BeUser::find()->select('id')->where(['id' => $ids, 'status' => EntityModelStatus::STATUS_ACTIVE])
            ->andWhere(['blocked_at' => null])->column();
        foreach ($admins as $id) {
            if ($manager->checkAccess((string) $id, '/*')) {
                return;
            }
        }
        throw new ConflictHttpException('至少需要保留一个启用且拥有全局权限的管理员。');
    }

    public static function item($manager, $name, int $type = null)
    {
        if ((!is_string($name) && !is_int($name)) || (string) $name === '') {
            throw new BadRequestHttpException('缺少有效的授权名称。');
        }
        $item = $manager->getItem($name);
        if ($item === null || ($type !== null && (int) $item->type !== $type)) {
            throw new NotFoundHttpException('角色或权限不存在。');
        }
        return $item;
    }

    public static function names($values): array
    {
        if (!is_array($values)) {
            throw new BadRequestHttpException('请选择有效的角色或权限。');
        }
        foreach ($values as $value) {
            if (!is_string($value) || $value === '' || mb_strlen($value) > 64) {
                throw new BadRequestHttpException('授权名称无效。');
            }
        }
        return array_values(array_unique($values));
    }

    public static function snapshot(array $names): string
    {
        $names = array_map('strval', $names);
        sort($names, SORT_STRING);
        return hash('sha256', json_encode($names, JSON_UNESCAPED_UNICODE));
    }

    public static function delete($manager, $name, int $type): void
    {
        $item = self::item($manager, $name, $type);
        if ($name === '/*') {
            throw new ConflictHttpException('全局权限无法删除。');
        }
        $assigned = (new Query())->from($manager->assignmentTable)->where(['item_name' => $name])->exists($manager->db);
        $linked = (new Query())->from($manager->itemChildTable)
            ->where(['or', ['parent' => $name], ['child' => $name]])->exists($manager->db);
        if ($assigned || $linked) {
            throw new ConflictHttpException('该条目仍有直接授权或继承关系，请先解除关联。');
        }
        if (!$manager->remove($item)) {
            throw new ConflictHttpException('删除失败，请刷新后重试。');
        }
    }

    public static function changeChildren($manager, $name, int $type, $items, bool $add): int
    {
        $parent = self::item($manager, $name, $type);
        $children = $manager->getChildren($parent->name);
        $count = 0;
        foreach (self::names($items) as $name) {
            $child = self::item($manager, $name);
            $linked = isset($children[$child->name]);
            if ($add === $linked) {
                continue;
            }
            if ($add && ($parent->name === $child->name || !$manager->canAddChild($parent, $child))) {
                throw new ConflictHttpException('无法添加子项，继承关系会形成循环。');
            }
            if (!($add ? $manager->addChild($parent, $child) : $manager->removeChild($parent, $child))) {
                throw new ConflictHttpException('继承关系更新失败。');
            }
            $count++;
        }
        return $count;
    }
}
