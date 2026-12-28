<?php

namespace common\models\c2\entity;

use common\models\c2\query\BlindBoxPartyQuery;
use common\models\c2\statics\BlindBoxPartyKindType;
use common\models\c2\statics\BlindBoxPartyTableType;
use yii\behaviors\TimestampBehavior;
use yii\db\Expression;

/** Codex：城市组局活动的数据表模型。 */
class BlindBoxParty extends \cza\base\models\ActiveRecord
{
    public static function kinds()
    {
        return array_keys(BlindBoxPartyKindType::getData());
    }

    public static function tableName()
    {
        return '{{%blind_box_party}}';
    }

    public static function find()
    {
        return new BlindBoxPartyQuery(static::class);
    }

    public function rules()
    {
        return [
            [['city_code', 'city_name', 'kind', 'title', 'starts_at', 'table_types', 'fee_fen'], 'required'],
            ['city_code', 'match', 'pattern' => '/\A[0-9]{6}\z/'],
            ['kind', 'in', 'range' => self::kinds()],
            [['starts_at', 'alternate_starts_at', 'extra_starts_at'], 'datetime', 'format' => 'php:Y-m-d H:i:s'],
            [['alternate_starts_at', 'extra_starts_at', 'venue_unlock_hours'], 'default', 'value' => null],
            ['city_name', 'string', 'max' => 32],
            ['eyebrow', 'string', 'max' => 100],
            [['title', 'fee_label'], 'string', 'max' => 120],
            [['subtitle', 'duration_note'], 'string', 'max' => 255],
            ['cover_url', 'url', 'validSchemes' => ['http', 'https']],
            [['table_types', 'tags', 'fee_items', 'party_sizes'], 'validateJsonList'],
            ['how_to_html', 'string'],
            [['today_bookable', 'status'], 'in', 'range' => [0, 1]],
            [['fee_fen', 'enrolled_count', 'venue_unlock_hours', 'free_cancellation_hours'], 'integer', 'min' => 0],
            [['capacity', 'seats_per_table'], 'integer', 'min' => 1],
        ];
    }

    /** Codex：拒绝非数组格式的配置，桌型限用已定义的英文键。 */
    public function validateJsonList($attribute)
    {
        $items = is_string($this->$attribute) ? json_decode($this->$attribute) : null;
        if (!is_array($items)) {
            $this->addError($attribute, '请输入 JSON 数组');
            return;
        }
        if ($attribute === 'table_types' && (!$items || array_filter($items, static function ($type) {
            return !is_string($type) || !array_key_exists($type, BlindBoxPartyTableType::getData());
        }))) {
            $this->addError($attribute, '请选择有效的桌型');
        }
    }

    /** Codex：以活动当前开放的桌型为准。 */
    public function supportsTableType(string $type): bool
    {
        return BlindBoxPartyTableType::getData($type) !== null && in_array($type, $this->jsonList('table_types'), true);
    }

    protected function jsonList($attribute, array $default = [])
    {
        $items = json_decode((string) $this->$attribute, true);
        return is_array($items) ? array_values($items) : $default;
    }
}
