<?php

use common\models\c2\statics\BlindBoxPartyKindType;
use common\models\c2\statics\BlindBoxPartyTableType;
use yii\db\Migration;
use yii\db\Query;

/** Codex：录入首批开放城市和每城三场示例活动。 */
class m261216_000003_seed_blind_box_party_cities extends Migration
{
    private const CITIES = [
        ['110100', '北京', 39.9042, 116.4074],
        ['310100', '上海', 31.2304, 121.4737],
        ['440100', '广州', 23.1291, 113.2644],
        ['440300', '深圳', 22.5431, 114.0579],
        ['330100', '杭州', 30.2741, 120.1551],
        ['510100', '成都', 30.5728, 104.0668],
        ['430100', '长沙', 28.2282, 112.9388],
        ['420100', '武汉', 30.5928, 114.3055],
        ['500100', '重庆', 29.5630, 106.5516],
        ['120100', '天津', 39.0842, 117.2009],
        ['320100', '南京', 32.0603, 118.7969],
        ['320500', '苏州', 31.2989, 120.5853],
        ['830000', '乌鲁木齐', 43.8010, 87.6005],
    ];

    public function safeUp()
    {
        $cityTable = '{{%blind_box_party_city}}';
        $partyTable = '{{%blind_box_party}}';
        $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Shanghai'));
        $plans = [
            [BlindBoxPartyKindType::TYPE_WINE, '城市初见', 2, '20:30:00', 11800, 24],
            [BlindBoxPartyKindType::TYPE_DINNER, '下班饭搭子', 4, '19:00:00', 5800, null],
            [BlindBoxPartyKindType::TYPE_WINE, '好久不见陌生人', 6, '20:00:00', 9800, 24],
        ];
        foreach (self::CITIES as $position => [$code, $name, $latitude, $longitude]) {
            if (!(new Query())->from($cityTable)->where(['code' => $code])->exists($this->db)) {
                $this->insert($cityTable, [
                    'code' => $code, 'name' => $name, 'latitude' => $latitude, 'longitude' => $longitude, 'position' => $position,
                ]);
            }
            foreach ($plans as [$kind, $theme, $offset, $time, $fee, $unlockHours]) {
                $title = $name . ' · ' . $theme . ' · ' . BlindBoxPartyKindType::getLabel($kind);
                if ((new Query())->from($partyTable)->where(['city_code' => $code, 'title' => $title])->exists($this->db)) {
                    continue;
                }
                $wine = $kind === BlindBoxPartyKindType::TYPE_WINE;
                $date = $today->modify('+' . $offset . ' days');
                $this->insert($partyTable, [
                    'city_code' => $code, 'city_name' => $name, 'kind' => $kind, 'title' => $title,
                    'subtitle' => $wine ? '6 人一桌 · 含一杯饮品 · 定制话题卡牌' : '6 人一桌 · 现场 AA · 定制话题卡牌',
                    'starts_at' => $date->format('Y-m-d') . ' ' . $time,
                    'alternate_starts_at' => $wine ? $date->modify('+1 day')->format('Y-m-d') . ' ' . $time : null,
                    'duration_note' => '预计 2–3 小时',
                    'venue_title' => $name . ($wine ? ' · 市中心合作清吧' : ' · 市中心合作餐厅'),
                    'venue_unlock_hours' => $unlockHours,
                    'table_types' => json_encode([BlindBoxPartyTableType::BALANCE, BlindBoxPartyTableType::FEMALE]),
                    'fee_fen' => $fee,
                    'fee_items' => json_encode([
                        ['label' => '包含', 'value' => $wine ? '一杯饮品、定制卡牌和活动组织' : '定制卡牌和活动组织'],
                        ['label' => '额外消费', 'value' => '现场自点或同桌 AA'],
                    ], JSON_UNESCAPED_UNICODE),
                    'tags' => json_encode($wine ? ['含一杯饮品', '六人小桌'] : ['饭钱现场 AA', '六人小桌'], JSON_UNESCAPED_UNICODE),
                    'how_to_html' => '<ol><li>选择日期和桌型。</li><li>活动当天按时到场。</li><li>用桌上的话题卡开启聊天。</li></ol>',
                ]);
            }
        }
    }

    public function safeDown()
    {
        echo "Initial cities and activities may have been edited or booked and are retained.\n";
        return false;
    }
}
