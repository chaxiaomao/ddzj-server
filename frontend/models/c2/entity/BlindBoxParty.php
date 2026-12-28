<?php

namespace frontend\models\c2\entity;

use common\models\c2\statics\BlindBoxPartyTableType;
use DateTimeImmutable;
use DateTimeZone;
use yii\helpers\HtmlPurifier;

/** Codex：将活动数据转换为小程序列表和详情需要的字段。 */
class BlindBoxParty extends \common\models\c2\entity\BlindBoxParty
{
    public function fields()
    {
        return [
            'id' => static function ($model) { return (string) $model->id; },
            'cityCode' => 'city_code',
            'cityName' => 'city_name',
            'kind',
            'title',
            'cover_url',
            'upcomingStartsAt' => static function ($model) { return $model->upcomingStartsAt(); },
            'startsAt' => static function ($model) { return $model->dateTime($model->starts_at)->format(DATE_ATOM); },
            'feeFen' => static function ($model) { return (int) $model->fee_fen; },
            'tags' => static function ($model) { return $model->jsonList('tags'); },
            'enrolledCount' => static function ($model) { return (int) $model->enrolled_count; },
            'capacity' => static function ($model) { return (int) $model->capacity; },
        ];
    }

    private function dateTime($value)
    {
        return new DateTimeImmutable($value, new DateTimeZone('Asia/Shanghai'));
    }

    /** Codex：按开场时间排序并去重，供活动列表和详情共用。 */
    private function scheduledStarts()
    {
        $starts = [];
        foreach (['starts_at', 'alternate_starts_at', 'extra_starts_at'] as $field) {
            if ($this->$field) {
                $start = $this->dateTime($this->$field);
                $starts[$start->format(DATE_ATOM)] = ['id' => $field, 'start' => $start];
            }
        }
        ksort($starts);
        return $starts;
    }

    /** Codex：列表仅展示尚未开场的实际排期。 */
    private function upcomingStartsAt()
    {
        $now = $this->dateTime('now');
        $upcoming = array_filter($this->scheduledStarts(), static function ($option) use ($now) {
            return $option['start'] >= $now;
        });
        return array_keys($upcoming);
    }

    /** Codex：只输出实际填写的场次，并生成无开场时刻的今天补位项。 */
    private function dates()
    {
        $today = $this->dateTime('today')->format('Y-m-d');
        $options = [$this->dateOption('today', $today, null)];
        foreach ($this->scheduledStarts() as $option) {
            $date = $option['start']->format('Y-m-d');
            if ($date !== $today) {
                $options[] = $this->dateOption($option['id'], $date, $option['start']);
            }
        }
        return $options;
    }

    private function dateOption($id, $date, $start)
    {
        $available = (int) $this->enrolled_count < (int) $this->capacity;
        $option = [
            'id' => $id,
            'date' => $date,
            'startsAt' => $start ? $start->format(DATE_ATOM) : null,
            'feeFen' => (int) $this->fee_fen,
            'enrolledCount' => (int) $this->enrolled_count,
            'capacity' => (int) $this->capacity,
            'bookable' => $available && ($start ? $start >= $this->dateTime('now') : (bool) $this->today_bookable),
        ];
        if (!$start) {
            $option['label'] = '今天（补位）';
        }
        return $option;
    }

    public function detail()
    {
        $dates = $this->dates();
        $byId = array_column($dates, null, 'id');
        $upcoming = array_filter($dates, static function ($option) {
            return $option['startsAt'] !== null && $option['bookable'];
        });
        $defaultDateId = !empty($byId['starts_at']['bookable']) ? 'starts_at'
            : (reset($upcoming)['id'] ?? ($byId['starts_at']['id'] ?? $dates[0]['id']));
        $tables = [];
        foreach (array_unique(array_intersect($this->jsonList('table_types'), array_keys(BlindBoxPartyTableType::getData()))) as $id) {
            $table = BlindBoxPartyTableType::getData($id);
            $tables[] = ['id' => $id, 'title' => $table['label'], 'note' => $table['note']];
        }
        $partySizes = array_values(array_unique(array_filter(array_map('intval', $this->jsonList('party_sizes', [1, 2])), static function ($size) {
            return $size > 0;
        })));
        sort($partySizes);
        return [
            'id' => (string) $this->id, 'title' => $this->title, 'eyebrow' => $this->eyebrow,
            'subtitle' => $this->subtitle, 'coverUrl' => $this->cover_url, 'durationNote' => $this->duration_note,
            'venue' => [
                'unlockHours' => $this->venue_unlock_hours === null ? null : (int) $this->venue_unlock_hours,
            ],
            'tableSummary' => ['title' => $this->seats_per_table . ' 人/桌', 'note' => implode('或', array_column($tables, 'title'))],
            'dateTitle' => '选择场次', 'defaultDateId' => $defaultDateId, 'dates' => $dates,
            'tableTitle' => '选择桌型', 'tableTypes' => $tables,
            'fees' => ['title' => '费用说明', 'priceLabel' => $this->fee_label, 'items' => $this->jsonList('fee_items')],
            'howToTitle' => '怎么玩', 'howToHtml' => HtmlPurifier::process((string) $this->how_to_html),
            'freeCancellationHours' => (int) $this->free_cancellation_hours, 'partySizes' => $partySizes ?: [1],
        ];
    }
}
