<?php

namespace backend\models\c2\entity;

use common\models\c2\entity\BlindBoxPartyCity;
use cza\base\models\statics\EntityModelStatus;
use yii\helpers\HtmlPurifier;
use yii\db\Query;

/** Codex：沿用公共活动校验，由城市目录维护城市编码与名称的对应关系。 */
class BlindBoxParty extends \common\models\c2\entity\BlindBoxParty
{
    const EDITABLE_FIELDS = [
        'city_code', 'kind', 'title', 'eyebrow', 'subtitle', 'cover_url', 'starts_at',
        'alternate_starts_at', 'extra_starts_at', 'today_bookable', 'duration_note',
        'venue_unlock_hours', 'seats_per_table',
        'table_types', 'fee_fen', 'fee_label', 'fee_items', 'capacity', 'tags',
        'how_to_html', 'free_cancellation_hours', 'party_sizes', 'status',
    ];

    /** Codex：已有活动可保留历史城市，新增与换城以城市目录为准。 */
    public function applyEdit(array $values)
    {
        $this->setAttributes(array_intersect_key($values, array_flip(self::EDITABLE_FIELDS)));
        if (is_string($this->city_code) && preg_match('/\A[0-9]{6}\z/', $this->city_code)) {
            $city = BlindBoxPartyCity::findOne(['code' => $this->city_code]);
            if ($city !== null) {
                $this->city_name = $city->name;
            } elseif (!$this->isNewRecord && $this->city_code === $this->getOldAttribute('city_code')) {
                $this->city_name = $this->getOldAttribute('city_name');
            } else {
                $this->city_name = null;
            }
        }
        foreach (['cover_url', 'fee_items', 'tags', 'how_to_html', 'party_sizes'] as $field) {
            if ($this->$field === '') {
                $this->$field = null;
            }
        }

        $valid = $this->validate();
        if (!$this->city_name) {
            $this->addError('city_code', '请选择有效的组局城市。');
        }
        if (!$valid || $this->hasErrors()) {
            return false;
        }
        if (!$this->isNewRecord && $this->isAttributeChanged('seats_per_table', false)) {
            $occupancies = SignupOrder::find()->select(['occupied' => 'SUM(quantity)'])
                ->where(['party_id' => $this->id, 'status' => 1, 'payment_status' => SignupOrder::PAID])
                ->andWhere(['<>', 'table_no', ''])->groupBy(['event_date', 'table_no']);
            $largest = (int) (new Query())->from(['tables' => $occupancies])->max('occupied');
            if ((int) $this->seats_per_table < $largest) {
                $this->addError('seats_per_table', '每桌人数不能低于当前最大桌位的已分配人数（' . $largest . ' 人）。');
                return false;
            }
        }
        if (array_key_exists('how_to_html', $values)) {
            $this->how_to_html = $this->editorHtml();
            if (strlen((string) $this->how_to_html) > 65535) {
                $this->addError('how_to_html', '活动正文过长，请删减内容。');
                return false;
            }
        }
        return true;
    }

    /** Codex：清理现有和提交的正文，供管理端富文本安全回显。 */
    public function editorHtml()
    {
        return $this->how_to_html === null ? null : HtmlPurifier::process($this->how_to_html);
    }

    public function fields()
    {
        $fields = parent::fields();
        unset($fields['match_result'], $fields['venue_title'], $fields['venue_address'],
            $fields['venue_longitude'], $fields['venue_latitude'], $fields['venue_note']);
        return $fields;
    }

    public static function available()
    {
        return static::find()->andWhere(['<>', 'status', EntityModelStatus::STATUS_INACTIVE]);
    }

    public function rules()
    {
        return array_merge(parent::rules(), [
            [['status', 'today_bookable', 'capacity', 'seats_per_table', 'free_cancellation_hours'], 'required'],
            ['cover_url', 'string', 'max' => 500],
            ['fee_fen', 'integer', 'max' => 4294967295],
            [['capacity', 'seats_per_table', 'venue_unlock_hours', 'free_cancellation_hours'], 'integer', 'max' => 65535],
            [['eyebrow', 'subtitle', 'duration_note', 'fee_label'], 'default', 'value' => ''],
        ]);
    }
}
