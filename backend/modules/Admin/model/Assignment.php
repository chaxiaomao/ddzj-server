<?php

namespace backend\modules\Admin\model;

use backend\modules\Admin\components\RbacMutation;
use yii\rbac\Item;
use yii\web\ConflictHttpException;
use yii\web\NotFoundHttpException;
use backend\modules\Admin\components\route\Configs;
use backend\modules\Admin\components\route\Helper;
use Yii;

/**
 * Description of Assignment
 *
 * @author Misbahul D Munir <misbahuldmunir@gmail.com>
 * @since 2.5
 */
class Assignment extends \yii\base\BaseObject
{
    /**
     * @var integer User id
     */
    public $id;
    /**
     * @var \yii\web\IdentityInterface User
     */
    public $user;

    /**
     * @inheritdoc
     */
    public function __construct($id, $user = null, $config = array())
    {
        $this->id = $id;
        $this->user = $user;
        parent::__construct($config);
    }

    /**
     * Grands a roles from a user.
     * @param array $items
     * @return integer number of successful grand
     */
    public function assign($items)
    {
        return RbacMutation::run(function ($manager) use ($items) {
            $this->requireUser();
            $names = RbacMutation::names($items);
            $roles = [];
            $permissions = [];
            foreach ($names as $name) {
                $item = RbacMutation::item($manager, $name);
                if ((int) $item->type === Item::TYPE_ROLE) {
                    $roles[] = $item->name;
                } else {
                    $permissions[] = $item->name;
                }
            }
            return $this->replace($manager, $roles, $permissions);
        });
    }

    /**
     * Revokes a roles from a user.
     * @param array $items
     * @return integer number of successful revoke
     */
    public function revoke($items)
    {
        return RbacMutation::run(function ($manager) use ($items) {
            $this->requireUser();
            $current = $manager->getAssignments($this->id);
            $names = array_intersect(array_keys($current), RbacMutation::names($items));
            foreach ($names as $name) {
                if (!$manager->revoke(RbacMutation::item($manager, $name), $this->id)) {
                    throw new ConflictHttpException('授权已变化，请刷新后重试。');
                }
            }
            return count($names);
        });
    }

    /**
     * Get all available and assigned roles/permission
     * @return array
     */
    public function getItems()
    {
        $manager = Configs::authManager();
        $available = array_fill_keys(array_keys($manager->getRoles()), 'role')
            + array_fill_keys(array_keys($manager->getPermissions()), 'permission');
        $assigned = [];
        foreach ($manager->getAssignments($this->id) as $name => $item) {
            if (isset($available[$name])) {
                $assigned[$name] = $available[$name];
                unset($available[$name]);
            }
        }
        ksort($available);
        ksort($assigned);
        return ['available' => $available, 'assigned' => $assigned];
    }

    /**
     * @inheritdoc
     */
    public function __get($name)
    {
        if ($this->user) {
            return $this->user->$name;
        }
    }

    public function requireUser(): BeUser
    {
        if ((!is_string($this->id) && !is_int($this->id)) || !preg_match('/^[1-9][0-9]{0,18}$/D', (string) $this->id)) {
            throw new NotFoundHttpException('管理员不存在。');
        }
        $user = BeUser::findOne($this->id);
        if ($user === null) {
            throw new NotFoundHttpException('管理员不存在。');
        }
        return $user;
    }

    public function details($manager): array
    {
        $user = $this->requireUser();
        $directRoles = [];
        $directPermissions = [];
        $inherited = [];
        foreach ($manager->getAssignments($this->id) as $name => $assignment) {
            $item = RbacMutation::item($manager, $name);
            if ((int) $item->type === Item::TYPE_ROLE) {
                $directRoles[] = (string) $name;
            } else {
                $directPermissions[] = (string) $name;
            }
            $queue = $manager->getChildren($name);
            $visited = [];
            while ($queue !== []) {
                $child = array_pop($queue);
                if (isset($visited[$child->name])) {
                    continue;
                }
                $visited[$child->name] = true;
                if ((int) $child->type === Item::TYPE_PERMISSION) {
                    $inherited[$child->name][] = (string) $name;
                }
                foreach ($manager->getChildren($child->name) as $descendant) {
                    $queue[] = $descendant;
                }
            }
        }
        $options = static function (array $items): array {
            return array_values(array_map(static function ($item) {
                return ['name' => $item->description ? $item->description . '（' . $item->name . '）' : $item->name, 'value' => $item->name];
            }, $items));
        };

        return [
            'user' => $user->adminFields(),
            'roles' => $options($manager->getRoles()),
            'permissions' => $options($manager->getPermissions()),
            'assigned_roles' => $directRoles,
            'assigned_permissions' => $directPermissions,
            'inherited_permissions' => (object) $inherited,
            'revision' => RbacMutation::snapshot(array_merge($directRoles, $directPermissions)),
        ];
    }

    public function replace($manager, $roles, $permissions, $revision = null): int
    {
        $this->requireUser();
        $current = $manager->getAssignments($this->id);
        if ($revision !== null && $revision !== RbacMutation::snapshot(array_keys($current))) {
            throw new ConflictHttpException('管理员的授权已变化，请刷新后重试。');
        }
        $wanted = [];
        foreach ([Item::TYPE_ROLE => $roles, Item::TYPE_PERMISSION => $permissions] as $type => $names) {
            foreach (RbacMutation::names($names) as $name) {
                $item = RbacMutation::item($manager, $name, $type);
                $wanted[$item->name] = $item;
            }
        }

        foreach (array_diff_key($current, $wanted) as $name => $assignment) {
            if (!$manager->revoke(RbacMutation::item($manager, $name), $this->id)) {
                throw new ConflictHttpException('撤销授权失败。');
            }
        }
        foreach (array_diff_key($wanted, $current) as $item) {
            $manager->assign($item, $this->id);
        }

        return count($wanted);
    }

    public function grant($items): int
    {
        return RbacMutation::run(function ($manager) use ($items) {
            $this->requireUser();
            $current = $manager->getAssignments($this->id);
            $count = 0;
            foreach (RbacMutation::names($items) as $name) {
                $item = RbacMutation::item($manager, $name);
                if (!isset($current[$item->name])) {
                    $manager->assign($item, $this->id);
                    $count++;
                }
            }
            return $count;
        });
    }
}
