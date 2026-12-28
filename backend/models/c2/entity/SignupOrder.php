<?php

namespace backend\models\c2\entity;

use common\models\c2\entity\FeUser;
use common\models\c2\statics\BlindBoxPartyTableType;

/** Codex：后台报名订单仅对外提供管理所需的字段。 */
class SignupOrder extends \common\models\c2\entity\SignupOrder
{
    public function getParty()
    {
        return $this->hasOne(BlindBoxParty::class, ['id' => 'party_id']);
    }

    public function getSignupUser()
    {
        return $this->hasOne(FeUser::class, ['id' => 'user_id']);
    }

    public function fields()
    {
        return [
            'id', 'title', 'event_date', 'starts_at', 'table_type', 'created_at',
            'payment_status', 'table_no', 'checked_in_at',
            'party_id' => function () { return (string) $this->party_id; },
            'user_id' => function () { return (string) $this->user_id; },
            'quantity' => function () { return (int) $this->quantity; },
            'total_fen' => function () { return (int) $this->total_fen; },
            'user_name' => function () { return $this->signupUser->display_name ?? null; },
            'table_type_label' => function () {
                return BlindBoxPartyTableType::getData($this->table_type, 'label') ?? $this->table_type;
            },
        ];
    }

    public function detail(): array
    {
        $party = $this->party;
        $user = $this->signupUser;
        return $this->toArray() + [
            'paid_at' => $this->paid_at,
            'expires_at' => $this->expires_at,
            'profile_at' => $this->profile_at,
            'date_option' => $this->date_option,
            'price_fen' => (int) $this->price_fen,
            'discount_fen' => (int) $this->discount_fen,
            'coupon_id' => $this->coupon_id,
            'contact_mobile' => $this->contact_mobile,
            'party' => $party ? [
                'id' => (string) $party->id, 'title' => $party->title, 'city_name' => $party->city_name,
                'seats_per_table' => (int) $party->seats_per_table,
            ] : null,
            'venue_address' => $this->venue_address,
            'meeting_location' => $this->meetingLocation(),
            'user' => $user ? [
                'id' => (string) $user->id, 'display_name' => $user->display_name,
                'avatar' => $user->wx_avatar ?: $user->avatar, 'mobile_number' => $user->mobile_number,
                'gender' => $user->gender, 'birthday' => $user->birthday, 'city_code' => $user->city_code,
                'profile_ready' => $user->hasSignupProfile(),
            ] : null,
        ];
    }
}
