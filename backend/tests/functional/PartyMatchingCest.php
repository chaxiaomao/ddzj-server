<?php

namespace backend\tests\functional;

use backend\models\c2\entity\SignupOrder;
use backend\models\c2\search\BlindBoxPartySearch;
use backend\modules\BlindBoxParty\services\PartyMatching;
use PHPUnit\Framework\Assert;
use Yii;
use yii\web\ConflictHttpException;
use yii\web\NotFoundHttpException;

class PartyMatchingCest
{
    public function matchesByBeijingSignupDayAndSupportsManualChanges(): void
    {
        $db = Yii::$app->db;
        $db->open();
        $prefix = $db->tablePrefix;
        $schemaCache = $db->enableSchemaCache;
        $db->enableSchemaCache = false;
        $tables = ['blind_box_party', 'blind_box_party_city', 'blind_box_party_group', 'signup_order', 'fe_user'];
        $source = [];
        foreach ($tables as $table) {
            $source[$table] = $db->quoteSql('{{%' . $table . '}}');
        }
        $db->tablePrefix = 'test_party_match_' . bin2hex(random_bytes(4)) . '_';
        try {
            foreach ($tables as $table) {
                if ($table === 'blind_box_party_group') {
                    continue;
                }
                $db->createCommand('CREATE TEMPORARY TABLE {{%' . $table . '}} LIKE ' . $source[$table])->execute();
            }
            $orderTable = '{{%signup_order}}';
            if ($db->createCommand("SHOW COLUMNS FROM $orderTable WHERE Field = 'checkin_session'")->queryOne()) {
                $db->createCommand()->dropIndex('ux_signup_session_checkin', $orderTable)->execute();
                foreach (['checkin_session', 'session_checkin_code', 'venue_address', 'venue_longitude', 'venue_latitude'] as $column) {
                    $db->createCommand()->dropColumn($orderTable, $column)->execute();
                }
            }
            // 迁移前后的本地库都可作为表结构来源。
            foreach (['blind_box_party' => ['match_completed_at', 'match_result'], 'signup_order' => ['table_assigned_at']] as $table => $columns) {
                foreach ($columns as $column) {
                    $name = '{{%' . $table . '}}';
                    if ($db->createCommand('SHOW COLUMNS FROM ' . $name . ' WHERE Field = :column', [':column' => $column])->queryOne()) {
                        $db->createCommand()->dropColumn($name, $column)->execute();
                    }
                }
            }
            require_once Yii::getAlias('@console/migrations/m261227_000001_add_party_matching.php');
            $migration = new class(['db' => $db]) extends \m261227_000001_add_party_matching {
                public function createTable($table, $columns, $options = null)
                {
                    $sql = $this->db->getQueryBuilder()->createTable($table, $columns, $options);
                    $this->db->createCommand(preg_replace('/^CREATE TABLE /', 'CREATE TEMPORARY TABLE ', $sql))->execute();
                }
            };
            $migration->up();
            require_once Yii::getAlias('@console/migrations/m261227_000002_add_party_table_location.php');
            (new \m261227_000002_add_party_table_location(['db' => $db]))->up();
            $this->exerciseMatching();
            $this->exerciseTableManagement();
        } finally {
            foreach ($tables as $table) {
                $db->createCommand('DROP TEMPORARY TABLE IF EXISTS {{%' . $table . '}}')->execute();
            }
            $db->tablePrefix = $prefix;
            $db->enableSchemaCache = $schemaCache;
        }
    }

    private function exerciseMatching(): void
    {
        $db = Yii::$app->db;
        foreach ([701, 702, 703] as $id) {
            $db->createCommand()->insert('{{%blind_box_party}}', [
                'id' => $id, 'city_code' => '990100', 'city_name' => 'Test city',
                'kind' => 'dinner', 'title' => 'Test party', 'starts_at' => '2027-01-02 12:00:00',
                'alternate_starts_at' => '2027-01-02 15:00:00', 'extra_starts_at' => '2027-01-03 12:00:00',
                'table_types' => '["balance","female"]', 'seats_per_table' => 3, 'fee_fen' => 100,
            ])->execute();
        }
        foreach (['female', 'female', 'female', 'male', 'unknown'] as $index => $gender) {
            $db->createCommand()->insert('{{%fe_user}}', [
                'id' => $index + 1, 'username' => 'test-' . $index, 'status' => 1,
                'gender' => $gender, 'policy_consent' => 'test',
            ])->execute();
        }
        $beforeMidnight = '2026-12-27 15:59:59';
        $afterMidnight = '2026-12-27 16:00:00';
        $this->order('female-pair', 1, 'female', 2, $beforeMidnight);
        $this->order('female-solo', 2, 'female', 1, $beforeMidnight);
        $this->order('repeat-pair', 1, 'female', 1, $beforeMidnight);
        $this->order('next-day', 3, 'female', 1, $afterMidnight);
        $this->order('male-female-table', 4, 'female', 1, $beforeMidnight);
        $this->order('unknown-gender', 5, 'female', 1, $beforeMidnight);
        $this->order('closed', 2, 'female', 1, $beforeMidnight, ['payment_status' => SignupOrder::CLOSED]);
        $this->order('unpaid', 1, 'female', 1, $beforeMidnight, ['payment_status' => SignupOrder::PENDING]);
        $this->order('inactive', 1, 'female', 1, $beforeMidnight, ['status' => 0]);
        $this->order('legacy', 4, 'balance', 3, $beforeMidnight, ['table_no' => '1', 'checkin_code' => 'AABB11223344']);
        $this->order('other-session', 2, 'female', 1, $beforeMidnight, ['starts_at' => '2027-01-02 15:00:00']);
        $this->order('other-party', 2, 'female', 1, $beforeMidnight, ['party_id' => 702]);
        $this->order('zero-group', 2, 'female', 1, $beforeMidnight, ['party_id' => 703]);

        $preview = PartyMatching::preview('701');
        Assert::assertSame(11, $preview['successful']);
        Assert::assertSame(3, $preview['assigned']);
        Assert::assertSame(8, $preview['pending']);
        Assert::assertNull($preview['completed_at']);
        Assert::assertNull((new BlindBoxPartySearch())->search([])->getModels()[0]->toArray()['match_completed_at']);

        $result = PartyMatching::execute('701');
        Assert::assertSame(1, $result['groups_created']);
        Assert::assertSame(3, $result['assigned']);
        Assert::assertSame(5, $result['remaining']);
        Assert::assertSame(5, array_sum($result['reasons']));
        Assert::assertNull(SignupOrder::findOne('repeat-pair')->table_no);
        Assert::assertSame($result, PartyMatching::execute('701'));

        $list = (new BlindBoxPartySearch())->search([])->getModels();
        $summary = array_column(array_map(static function ($party) { return $party->toArray(); }, $list), null, 'id')[701];
        Assert::assertSame($result['completed_at'], $summary['match_completed_at']);
        Assert::assertArrayNotHasKey('match_result', $summary);
        $details = PartyMatching::details('701', null, 1);
        Assert::assertArrayNotHasKey('venue', $details);
        Assert::assertSame([
            ['key' => '2027-01-02|2027-01-02 12:00:00', 'label' => '主场次',
                'event_date' => '2027-01-02', 'starts_at' => '2027-01-02 12:00:00',
                'successful' => 10, 'assigned' => 6, 'pending' => 4, 'assigned_tables' => 2],
            ['key' => '2027-01-02|2027-01-02 15:00:00', 'label' => '第二场',
                'event_date' => '2027-01-02', 'starts_at' => '2027-01-02 15:00:00',
                'successful' => 1, 'assigned' => 0, 'pending' => 1, 'assigned_tables' => 0],
            ['key' => '2027-01-03|2027-01-03 12:00:00', 'label' => '第三场',
                'event_date' => '2027-01-03', 'starts_at' => '2027-01-03 12:00:00',
                'successful' => 0, 'assigned' => 0, 'pending' => 0, 'assigned_tables' => 0],
        ], $details['sessions']);
        Assert::assertCount(2, $details['groups']);
        Assert::assertSame('1', $details['groups'][0]['number']);
        $group = $details['groups'][1];
        Assert::assertSame('2', $group['number']);
        Assert::assertSame('2026-12-27', $group['signup_date']);
        Assert::assertSame(3, $group['count']);
        Assert::assertNull(SignupOrder::findOne('other-party')->table_no);
        Assert::assertNotNull(SignupOrder::findOne('female-pair')->table_assigned_at);

        $pairCode = SignupOrder::findOne('female-pair')->issuedCheckinCode();
        Assert::assertRegExp('/^[0-9]{4}$/D', $pairCode);
        Assert::assertNotSame($pairCode, SignupOrder::findOne('female-solo')->issuedCheckinCode());
        $otherKey = '2027-01-02|2027-01-02 15:00:00';
        Assert::assertNull(PartyMatching::details('701', null, 1, $otherKey)['selected_id']);
        $otherGroup = PartyMatching::createTable('701', 0, $otherKey)['group_id'];
        Assert::assertSame(['other-session'], array_column(PartyMatching::details('701', null, 1, $otherKey)['pool'], 'id'));

        $location = ['venue_address' => 'Table two bistro', 'venue_longitude' => '121.500000', 'venue_latitude' => '31.200000'];
        PartyMatching::saveLocation('701', $group['id'], $location);
        Assert::assertSame(['name' => 'Table two bistro', 'longitude' => 121.5, 'latitude' => 31.2], SignupOrder::findOne('female-solo')->meetingLocation());
        Assert::assertNull(SignupOrder::findOne('legacy')->venue_address);
        Assert::assertSame('AABB11223344', SignupOrder::findOne('legacy')->issuedCheckinCode());
        Assert::assertSame('Table two bistro', PartyMatching::details('701', $group['id'], 1)['groups'][1]['venue_address']);

        $table = '{{%blind_box_party_group}}';
        $db->createCommand()->update($table, ['signup_date' => '2026-12-31'], ['id' => $group['id']])->execute();
        $this->order('new-pair', 3, 'female', 2, $beforeMidnight);
        PartyMatching::remove('701', $group['id'], 'female-solo');
        $order = SignupOrder::findOne('female-solo');
        Assert::assertSame(SignupOrder::PAID, $order->payment_status);
        Assert::assertNull($order->issuedCheckinCode());
        Assert::assertNull($order->table_assigned_at);
        Assert::assertSame(SignupOrder::venueAttributes(null), $order->getAttributes(array_keys($location)));
        $details = PartyMatching::details('701', $group['id'], 1);
        Assert::assertSame('2026-12-27', $details['groups'][1]['signup_date']);
        Assert::assertSame(['female-solo'], array_column($details['pool'], 'id'));
        Assert::assertSame(5, $details['sessions'][0]['assigned']);
        Assert::assertSame(7, $details['sessions'][0]['pending']);
        Assert::assertSame('2027-01-02 12:00:00', $details['members'][0]['starts_at']);
        Assert::assertSame('2027-01-02', $details['pool'][0]['event_date']);
        Assert::assertNotEmpty($details['pool'][0]['table_type_label']);

        foreach ([['new-pair'], ['repeat-pair'], ['next-day'], ['male-female-table'], ['other-session'], ['other-party'], ['female-pair'],
            ['female-solo', 'next-day']] as $ids) {
            try {
                PartyMatching::save('701', $group['id'], $ids);
                Assert::fail('An incompatible order was accepted.');
            } catch (ConflictHttpException $error) {
                Assert::assertNull(SignupOrder::findOne('female-solo')->table_no);
            }
        }
        try {
            PartyMatching::details('702', $group['id'], 1);
            Assert::fail('Another activity exposed a table.');
        } catch (NotFoundHttpException $error) {
            Assert::assertNull(SignupOrder::findOne('other-party')->table_no);
        }

        PartyMatching::save('701', $group['id'], ['female-solo']);
        Assert::assertSame($location, SignupOrder::findOne('female-solo')->getAttributes(array_keys($location)));
        Assert::assertNull(SignupOrder::findOne('other-session')->venue_address);
        PartyMatching::save('701', $otherGroup, ['other-session']);
        SignupOrder::updateAll(['session_checkin_code' => $pairCode], ['id' => 'other-session']);
        Assert::assertSame($pairCode, SignupOrder::findOne('other-session')->issuedCheckinCode());
        SignupOrder::updateAll(['checked_in_at' => '2027-01-02 12:00:00'], ['id' => 'female-solo']);
        try {
            PartyMatching::remove('701', $group['id'], 'female-solo');
            Assert::fail('A checked-in member was removed.');
        } catch (ConflictHttpException $error) {
            Assert::assertSame('2', SignupOrder::findOne('female-solo')->table_no);
        }
        SignupOrder::updateAll(['checked_in_at' => null], ['id' => 'female-solo']);
        Assert::assertSame(3, PartyMatching::details('701', $group['id'], 1)['groups'][1]['count']);
        PartyMatching::remove('701', $group['id'], 'female-solo');
        PartyMatching::remove('701', $group['id'], 'female-pair');
        $details = PartyMatching::details('701', $group['id'], 1);
        Assert::assertSame('2', $details['groups'][1]['number']);
        Assert::assertSame(0, $details['groups'][1]['count']);
        Assert::assertSame('2026-12-27', $details['groups'][1]['signup_date']);
        Assert::assertSame(1, $details['sessions'][0]['assigned_tables']);
        Assert::assertContains('female-pair', array_column($details['pool'], 'id'));
        Assert::assertNotContains('next-day', array_column($details['pool'], 'id'));
        Assert::assertSame($result, $details['result']);
        $zero = PartyMatching::execute('703');
        Assert::assertSame(0, $zero['groups_created']);
        Assert::assertSame($zero, PartyMatching::details('703', null, 1)['result']);
        try {
            PartyMatching::details('703', $group['id'], 1);
            Assert::fail('Another matched activity exposed a table.');
        } catch (NotFoundHttpException $error) {
            Assert::assertSame(404, $error->statusCode);
        }
    }

    private function exerciseTableManagement(): void
    {
        $db = Yii::$app->db;
        $id = '704';
        $db->createCommand()->insert('{{%blind_box_party}}', [
            'id' => $id, 'city_code' => '990100', 'city_name' => 'Test city',
            'kind' => 'dinner', 'title' => 'Table management', 'starts_at' => '2027-01-02 12:00:00',
                'table_types' => '["balance","female"]', 'seats_per_table' => 6, 'fee_fen' => 100,
        ])->execute();
        $details = PartyMatching::details($id, null, 1);
        Assert::assertSame([], $details['groups']);
        Assert::assertNull($details['result']);
        $this->assertMatchConflict(static function () use ($id) { PartyMatching::createTable($id, 0); });

        $signupTime = '2026-12-27 15:59:59';
        for ($user = 10; $user < 17; $user++) {
            $db->createCommand()->insert('{{%fe_user}}', [
                'id' => $user, 'username' => 'table-management-' . $user, 'status' => 1,
                'gender' => 'female', 'policy_consent' => 'test',
            ])->execute();
            if ($user < 16) {
                $this->order('manage-' . $user, $user, 'female', 1, $signupTime, ['party_id' => $id]);
            }
        }
        $this->order('manage-unpaid', 16, 'female', 1, $signupTime, ['party_id' => $id, 'payment_status' => SignupOrder::PENDING]);
        $this->order('manage-duplicate', 10, 'female', 1, $signupTime, ['party_id' => $id]);
        $first = PartyMatching::createTable($id, 0)['group_id'];
        $firstDetails = PartyMatching::details($id, $first, 1);
        Assert::assertSame('1', $firstDetails['groups'][0]['number']);
        Assert::assertSame(0, $firstDetails['groups'][0]['count']);
        Assert::assertSame(7, $firstDetails['pool_total']);
        $this->assertMatchConflict(static function () use ($id) { PartyMatching::createTable($id, 1); });

        $this->order('manage-seventh', 16, 'female', 1, $signupTime, ['party_id' => $id]);
        $this->assertMatchConflict(static function () use ($id) { PartyMatching::createTable($id, 0); });
        $second = PartyMatching::createTable($id, 1)['group_id'];
        $this->assertMatchConflict(static function () use ($id) { PartyMatching::createTable($id, 2); });
        PartyMatching::save($id, $first, ['manage-11', 'manage-12', 'manage-13', 'manage-14']);
        $db->createCommand()->update('{{%blind_box_party_group}}', ['signup_date' => '2026-12-31'], ['id' => $first])->execute();
        Assert::assertSame(['assigned' => 2], PartyMatching::matchTable($id, $first));
        $this->assertMatchConflict(static function () use ($id, $first) { PartyMatching::matchTable($id, $first); });
        Assert::assertSame(['assigned' => 1], PartyMatching::matchTable($id, $second));
        Assert::assertSame(['assigned' => 0], PartyMatching::matchTable($id, $second));

        $details = PartyMatching::details($id, $second, 1);
        Assert::assertNull($details['result']);
        Assert::assertSame($second, $details['selected_id']);
        Assert::assertSame(['1', '2'], array_column($details['groups'], 'number'));
        Assert::assertSame([6, 1], array_column($details['groups'], 'count'));
        Assert::assertCount(1, $details['members']);
        Assert::assertSame(0, $details['pool_total']);
        Assert::assertNull(SignupOrder::findOne('manage-unpaid')->table_no);
        PartyMatching::remove($id, $second, $details['members'][0]['id']);
        Assert::assertSame([6, 0], array_column(PartyMatching::details($id, $second, 1)['groups'], 'count'));
    }

    private function assertMatchConflict(callable $operation): void
    {
        try {
            $operation();
            Assert::fail('Expected the table operation to be rejected.');
        } catch (ConflictHttpException $error) {
            Assert::assertSame(409, $error->statusCode);
        }
    }

    private function order(string $id, int $user, string $type, int $quantity, string $created, array $overrides = []): void
    {
        Yii::$app->db->createCommand()->insert('{{%signup_order}}', $overrides + [
            'id' => $id, 'party_id' => 701, 'user_id' => $user, 'request_id' => $id, 'title' => 'Test order',
            'city_code' => '990100', 'event_date' => '2027-01-02', 'date_option' => 'starts_at',
            'starts_at' => '2027-01-02 12:00:00', 'table_type' => $type, 'quantity' => $quantity,
            'price_fen' => 100, 'discount_fen' => 0, 'total_fen' => 100, 'payment_status' => SignupOrder::PAID,
            'created_at' => $created, 'expires_at' => '2026-12-28 01:00:00',
        ])->execute();
    }
}
