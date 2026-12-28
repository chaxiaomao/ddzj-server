<?php

namespace backend\tests\functional;

use backend\modules\Admin\components\RbacMutation;
use backend\modules\Admin\model\Assignment;
use backend\modules\Admin\model\AuthItem;
use backend\modules\Admin\model\BeUser;
use backend\modules\Admin\model\Role;
use PHPUnit\Framework\Assert;
use Yii;
use yii\rbac\Item;
use yii\web\ConflictHttpException;
use yii\web\ForbiddenHttpException;

class RbacCest
{
    public function preservesGrantsAndRollsBackInvalidChanges(): void
    {
        $manager = Yii::$app->authManager;
        $db = $manager->db;
        $db->open();
        $prefix = $db->tablePrefix;
        $schemaCache = $db->enableSchemaCache;
        $identity = Yii::$app->user->identity;
        $db->tablePrefix = 'test_rbac_' . bin2hex(random_bytes(4)) . '_';
        $db->enableSchemaCache = false;

        $schemas = [
            'be_user' => 'id BIGINT PRIMARY KEY, username VARCHAR(255), email VARCHAR(255), status INT, blocked_at DATETIME, last_login_at DATETIME, created_at DATETIME',
            'auth_item' => 'name VARCHAR(64) PRIMARY KEY, type INT NOT NULL, description TEXT, rule_name VARCHAR(64), data TEXT, created_at INT, updated_at INT',
            'auth_item_child' => 'parent VARCHAR(64), child VARCHAR(64), PRIMARY KEY (parent, child)',
            'auth_assignment' => 'item_name VARCHAR(64), user_id VARCHAR(64), created_at INT, PRIMARY KEY (item_name, user_id)',
            'auth_rule' => 'name VARCHAR(64) PRIMARY KEY, data TEXT, created_at INT, updated_at INT',
        ];

        try {
            foreach ($schemas as $table => $schema) {
                $db->createCommand('CREATE TEMPORARY TABLE {{%' . $table . '}} (' . $schema . ') ENGINE=InnoDB')->execute();
            }
            $db->createCommand()->batchInsert('{{%be_user}}', ['id', 'username', 'status'], [
                [1, 'rbac-root-fixture', 1],
                [2, 'rbac-member-fixture', 1],
            ])->execute();

            $global = $manager->createPermission('/*');
            $manager->add($global);
            $manager->assign($global, '1');
            Yii::$app->user->setIdentity(BeUser::findOne(1));

            $report = $manager->createPermission('reports');
            $manager->add($report);
            $staff = $manager->createRole('staff');
            $manager->add($staff);
            $lead = $manager->createRole('lead');
            $manager->add($lead);
            $manager->addChild($staff, $report);
            $manager->addChild($lead, $staff);

            $assignment = new Assignment('2');
            $initial = $assignment->details($manager)['revision'];
            RbacMutation::run(static function ($manager) use ($assignment, $initial) {
                $assignment->replace($manager, ['lead'], ['reports'], $initial);
            });
            $state = $assignment->details($manager);
            Assert::assertSame(['reports'], $state['assigned_permissions']);
            Assert::assertSame(['lead'], $state['inherited_permissions']->reports);
            RbacMutation::run(static function ($manager) use ($assignment, $state) {
                $assignment->replace($manager, ['lead'], [], $state['revision']);
            });
            Assert::assertSame([], $assignment->details($manager)['assigned_permissions']);
            Assert::assertTrue($manager->checkAccess('2', 'reports'));

            $this->expectConflict(static function () use ($assignment, $initial) {
                RbacMutation::run(static function ($manager) use ($assignment, $initial) {
                    $assignment->replace($manager, [], [], $initial);
                });
            });
            $this->expectConflict(static function () {
                RbacMutation::run(static function ($manager) {
                    $staff = AuthItem::saveDefinition($manager, Item::TYPE_ROLE, 'staff', ['name' => 'staff', 'description' => 'changes must roll back']);
                    Role::replaceChildren($manager, $staff, ['lead'], RbacMutation::snapshot(['reports']));
                });
            });
            Assert::assertNull($manager->getRole('staff')->description);
            Assert::assertSame(['reports'], array_keys($manager->getChildren('staff')));

            $this->expectConflict(static function () {
                RbacMutation::run(static function ($manager) {
                    RbacMutation::delete($manager, 'reports', Item::TYPE_PERMISSION);
                });
            });
            $this->expectConflict(static function () use ($global) {
                RbacMutation::run(static function ($manager) use ($global) {
                    $manager->revoke($global, '1');
                });
            });
            Assert::assertTrue($manager->checkAccess('1', '/*'));

            Yii::$app->user->setIdentity(BeUser::findOne(2));
            try {
                RbacMutation::run(static function () {
                    Assert::fail('A limited administrator reached an RBAC mutation.');
                });
                Assert::fail('Expected a forbidden response.');
            } catch (ForbiddenHttpException $error) {
                Assert::assertSame(403, $error->statusCode);
            }
        } finally {
            Yii::$app->user->setIdentity($identity);
            foreach (array_keys($schemas) as $table) {
                $db->createCommand('DROP TEMPORARY TABLE IF EXISTS {{%' . $table . '}}')->execute();
            }
            $db->tablePrefix = $prefix;
            $db->enableSchemaCache = $schemaCache;
            $manager->invalidateCache();
        }
    }

    private function expectConflict(callable $operation): void
    {
        try {
            $operation();
            Assert::fail('Expected a conflict.');
        } catch (ConflictHttpException $error) {
            Assert::assertSame(409, $error->statusCode);
        }
    }
}
