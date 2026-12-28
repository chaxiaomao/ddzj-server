<?php

namespace console\controllers;

use backend\modules\Admin\components\RbacMutation;
use Yii;
use yii\console\Controller;
use yii\console\ExitCode;

/** Previews and inserts missing, reviewed backend route permissions. */
class RbacPermissionController extends Controller
{
    private const RETIRED_ROUTE = '/blind-box-party/signup-order/assign';

    public function actionIndex(): int
    {
        $this->report($this->catalog(), Yii::$app->authManager);
        $this->stdout("预览完成。执行 yii rbac-permission/apply 才会写入。\n");
        return ExitCode::OK;
    }

    public function actionApply(): int
    {
        $catalog = $this->catalog();
        [$added, $retired] = RbacMutation::run(static function ($manager) use ($catalog) {
            $added = 0;
            foreach ($catalog as $name => $description) {
                $existing = $manager->getItem($name);
                if ($existing !== null) {
                    if ((int) $existing->type !== \yii\rbac\Item::TYPE_PERMISSION) {
                        throw new \RuntimeException('发现同名角色：' . $name);
                    }
                    continue;
                }
                $permission = $manager->createPermission($name);
                $permission->description = $description;
                if (!$manager->add($permission)) {
                    throw new \RuntimeException('权限无法写入：' . $name);
                }
                $added++;
            }
            $old = $manager->getPermission(self::RETIRED_ROUTE);
            if ($old !== null && !$manager->remove($old)) {
                throw new \RuntimeException('无法移除已停用的报名分配权限。');
            }
            return [$added, $old !== null];
        }, true);
        $this->stdout("已补齐 {$added} 条权限。\n");
        if ($retired) {
            $this->stdout("已移除原报名订单批量分配权限。\n");
        }
        $this->report($catalog, Yii::$app->authManager);
        return ExitCode::OK;
    }

    private function catalog(): array
    {
        $catalog = require Yii::getAlias('@backend/modules/Admin/config/permission-catalog.php');
        foreach ($catalog as $name => $description) {
            if (!preg_match('~^/(?:[a-z0-9-]+/)+[a-z0-9-]+$~D', $name) || strlen($name) > 64 || trim($description) === '') {
                throw new \RuntimeException('权限清单存在无效条目。');
            }
        }
        return $catalog;
    }

    private function report(array $catalog, $manager): void
    {
        if ($manager->getPermission(self::RETIRED_ROUTE) !== null) {
            $this->stdout('[待移除] ' . self::RETIRED_ROUTE . " 原报名订单批量分配\n");
        }
        foreach ($catalog as $name => $description) {
            $item = $manager->getItem($name);
            $status = $item === null ? '缺失' : ((int) $item->type === \yii\rbac\Item::TYPE_PERMISSION ? '已有' : '同名角色');
            $this->stdout("[{$status}] {$name} {$description}\n");
        }
    }
}
