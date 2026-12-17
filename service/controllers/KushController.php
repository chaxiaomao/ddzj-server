<?php

namespace service\controllers;


use common\components\Wechat\KushWechatApi;
use common\components\Wechat\KushWechatpayment;
use common\components\Wechat\WechatApi;
use common\components\Wechat\Wechatpayment;
use common\helpers\CodeGenerator;
use common\models\c2\entity\KushSaleOrder;
use common\models\c2\statics\PayOrderState;
use common\rest\models\c2\statics\ResponseDatum;
use cza\base\models\statics\EntityModelStatus;
use service\models\c2\entity\KushFeUser;
use Yii;
use yii\helpers\ArrayHelper;

/**
 * Site controller
 */
class KushController extends \service\rest\controllers\Controller
{

    public $products = [
        1 => [
            'id' => 1,
            'name' => '绯色甄选
            【说不出的偏爱】',
            'sku' => 'tb156551',
            'stock' => 10,
            'description' => '绯，不止是一抹红。
它是心动初见的悸动，是炽热不息的偏爱，是藏在岁月里的坚定承诺。

精选高品质红玫瑰，以最纯粹的色泽，诠释爱的浓度；透明花袋设计，将花株的每一次盛放完整呈现，像爱情本身，纯粹、坚定、毫无保留。

花语：

♥ 热烈而真诚的爱
♥ 坚定不变的守护
♥ 只属于你的偏爱',
            'price' => '98.00',
            'badge' => '最受喜爱',
            'badge_icon' => true,
            'image' => FRONTEND_BASE_API . '/images/kush/kush_red_rose.png',
            'images' => [
                [
                    'thumb' => FRONTEND_BASE_API . '/images/kush/kush_red_rose.png',
                    'full' => FRONTEND_BASE_API . '/images/kush/kush_red_rose.png',
                ]
            ],
            'options' => [
                'Standard' => [
                    'name' => 'Standard',
                    'label' => '标准',
                    'price' => 98.00,
                ],
                'Deluxe' => [
                    'name' => 'Deluxe',
                    'label' => '豪华版（40株）',
                    'price' => 189.00,
                ],
            ],
        ],
        2 => [
            'id' => 2,
            'name' => '刘亦菲的戴安娜
            【羞于开口的牵挂】',
            'sku' => 'tb156552',
            'stock' => 10,
            'description' => '戴安娜，像她第一次回眸时的心动，也像无数次欲言又止后的坚定。粉色玫瑰象征着初见的悸动、温柔的守护，以及藏在细节里的偏爱。它不是轰轰烈烈的告白，而是“见过很多人，还是觉得你最特别”的认真。',
            'price' => '98.00',
            'badge' => '新品',
            'badge_icon' => false,
            'image' => FRONTEND_BASE_API . '/images/kush/kush_pink_rose.png',
            'images' => [
                [
                    'thumb' => FRONTEND_BASE_API . '/images/kush/kush_pink_rose.png',
                    'full' => FRONTEND_BASE_API . '/images/kush/kush_pink_rose.png',
                ]
            ],
            'options' => [
                'Standard' => [
                    'name' => 'Standard',
                    'label' => '标准',
                    'price' => 98.00,
                ],
                'Deluxe' => [
                    'name' => 'Deluxe',
                    'label' => '豪华版（40株）',
                    'price' => 189.00,
                ],
            ],
        ],
        3 => [
            'id' => 3,
            'name' => '爱与和平
            【不好开口的抱歉】',
            'sku' => 'tb156553',
            'stock' => 10,
            'description' => '白色玫瑰，干净、克制，却比任何语言都更坚定。它代表纯洁、尊重、忠诚与平和，是历经时间后依旧不变的心意。没有过多修饰，却足够真诚。',
            'price' => '98.00',
            'badge' => '新品',
            'badge_icon' => false,
            'image' => FRONTEND_BASE_API . '/images/kush/kush_white_rose.png',
            'images' => [
                [
                    'thumb' => FRONTEND_BASE_API . '/images/kush/kush_white_rose.png',
                    'full' => FRONTEND_BASE_API . '/images/kush/kush_white_rose.png',
                ]
            ],
            'options' => [
                'Standard' => [
                    'name' => 'Standard',
                    'label' => '标准',
                    'price' => 98.00,
                ],
                'Deluxe' => [
                    'name' => 'Deluxe',
                    'label' => '豪华版（40株）',
                    'price' => 189.00,
                ],
            ],
        ],
        4 => [
            'id' => 4,
            'name' => '假日公主
            【藏在心底的祝福】',
            'sku' => 'tb156554',
            'stock' => 10,
            'description' => '你出现之后，平凡的日子也开始发光。

黄色玫瑰像阳光洒进生活的那一刻，明亮、温暖、自由而治愈。它象征快乐、祝福、陪伴与希望，也代表“因为你，我开始期待每一个明天”。',
            'price' => '98.00',
            'badge' => '新品',
            'badge_icon' => false,
            'image' => FRONTEND_BASE_API . '/images/kush/kush_yellow_rose_300x300.png',
            'images' => [
                [
                    'thumb' => FRONTEND_BASE_API . '/images/kush/kush_yellow_rose_300x300.png',
                    'full' => FRONTEND_BASE_API . '/images/kush/kush_yellow_rose_300x300.png',
                ]
            ],
            'options' => [
                'Standard' => [
                    'name' => 'Standard',
                    'label' => '标准',
                    'price' => 98.00,
                ],
                'Deluxe' => [
                    'name' => 'Deluxe',
                    'label' => '豪华版（40株）',
                    'price' => 189.00,
                ],
            ],
        ],
    ];

    public function actionOptions()
    {
        $courier = [
            [
                'name' => '花屿骑士',
                'value' => 'handsome',
                'img' => FRONTEND_BASE_API . '/images/kush/courier/boy.png',
                'checked' => false,
            ],
            [
                'name' => '话汐精灵',
                'value' => 'beauty',
                'img' => FRONTEND_BASE_API . '/images/kush/courier/girl.png',
                'checked' => false,
            ],
        ];
        $rosePrice = 9.9;
        return ResponseDatum::getSuccessDatum([
            'courier' => $courier,
            'rosePrice' => $rosePrice,
        ]);
    }

    public function actionHome()
    {
        $introBanner = '有些话，我们替您来说。
We deliver your words.';
        // $introBanner = '有些话难以开口，就让花替你表达。';
        return ResponseDatum::getSuccessDatum([
            'introBanner' => $introBanner,
            'products' => $this->products,
        ]);
    }

    public function actionProductDetail($id)
    {
        $product = isset($this->products[$id]) ? $this->products[$id] : null;
        $product['options'] = array_values($product['options']);
        return ResponseDatum::getSuccessDatum([
            'product' => $product,
        ]);
    }

    public function actionCart($ids)
    {
        $data = [];
        if ($ids) {
            $idsarr = explode(',', $ids);
            if ($idsarr) {
                foreach ($idsarr as $id) {
                    $data[$id] = isset($this->products[$id]) ? $this->products[$id] : null;
                }
            }
        }
        return ResponseDatum::getSuccessDatum([
            'cartItems' => $data,
        ]);
    }

    public function actionWxlogin()
    {
        $code = Yii::$app->request->post('code');
        if (!$code) {
            return ResponseDatum::getErrorDatum('Code Invalid.');
        }
        $client = new KushWechatApi();
        $data = $client->jsCode2session($code);

        if (isset($data['errcode']) && $data['errcode'] != 0) {
            // throw new \yii\base\Exception($data['errmsg']);
            $this->addError('msg', $data['errmsg']);
            return null;
        }
        // $unionid = $data['unionid'];
        $openid = $data['openid'];
        $session_key = $data['session_key'];

        $user = KushFeUser::findOne(['vxmini_openid' => $openid]);
        if ($user && $user->status == EntityModelStatus::STATUS_ACTIVE) {
            // $user->updateAttributes([
            //    'access_token' =>  Yii::$app->security->generateRandomString()
            // ]);
            return ResponseDatum::getSuccessDatum(['user' => $user]);
        }

        $user = new KushFeUser();
        $user->uid = time();
        $user->vxmini_openid = $openid;
        $user->username = 'KUSH用户';
        $user->access_token = Yii::$app->security->generateRandomString();
        if ($user->save()) {
            return ResponseDatum::getSuccessDatum(['user' => $user]);
        }

        return ResponseDatum::getErrorDatum($user->errors);
    }

    public function actionCheckout()
    {
        $cartItems = Yii::$app->request->post('cartItems');
        $openid = Yii::$app->request->post('openid');
        $gift_message = Yii::$app->request->post('gift_message');
        $phone_number = Yii::$app->request->post('phone_number');
        $receiver_address = Yii::$app->request->post('receiver_address');
        $courier = Yii::$app->request->post('courier');

        $user = KushFeUser::findByVxMiniId($openid);

        if ($cartItems && $user) {
            $total_amount = 0;
            $pay_amount = 0;
            $desc = '';
            foreach ($cartItems as $cartItem) {
                if ($cartItem['quantity'] < 20) {
                    $cartItem['quantity'] = 20;
                }
                // $prod = $this->products[$cartItem['productId']];
                // $price = $prod['options'][$cartItem['option']]['price'];
                $base_price = 98;
                $price = ($cartItem['quantity'] - 20) * 9.9;
                $total_amount = $base_price + $price;
                // $desc .= "{$cartItem['name']}({$cartItem['option_label']}) 配送日期:{$cartItem['deliveryDate']}";
                $desc .= "{$cartItem['name']} {$cartItem['option_label']}({$cartItem['quantity']} 枝)";
            }
            $order = new KushSaleOrder();
            $order->uid = $user->uid;
            $order->gift_message = $gift_message;
            $order->phone_number = $phone_number;
            $order->receiver_address = $receiver_address;
            $order->courier = $courier;
            $order->total_amount = $total_amount;
            $order->pay_amount = $total_amount;
            $order->order_summary = $desc;
            $order->pay_state = 'CREATED';
            $order->order_state = 'CREATED';
            $order->order_no = CodeGenerator::getActivityCodeByDate($order);
            $order->ext = json_encode($cartItems, JSON_UNESCAPED_UNICODE);
            if ($order->save()) {
                $client = KushWechatpayment::getInstance();
                $package = $client->createMiniOrder($user, $order);
                if ($package && isset($package['prepay_id'])) {
                    return ResponseDatum::getSuccessDatum([
                        'params' => $client->requestPayment($package['prepay_id']),
                        'order' => $order
                    ]);
                }
            }

            return ResponseDatum::getErrorDatum($order->errors);
        }

        return ResponseDatum::getErrorDatum('参数错误！');
    }

    public function actionOrder($order_id)
    {
        $payment = KushWechatpayment::getInstance();
        $order = KushSaleOrder::findOne($order_id);
        if ($order) {
            if ($order->search_result == null || $order->pay_state != 'SUCCESS') {
                try {
                    $result = $payment->searchOrder($order->order_no);
                    $result2 = json_decode($result, true);
                    if (isset($result2['trade_state']) && $result2['trade_state'] == 'SUCCESS') {
                        $order->updateAttributes([
                            'search_result' => $result,
                            'pay_state' => $result2['trade_state'],
                            'order_state' => '待配送',
                        ]);
                    } else {
                        $order->updateAttributes([
                            'search_result' => $result,
                            'pay_state' => $result2['trade_state'],
                        ]);
                    }
                } catch (\Exception $e) {
                    return ResponseDatum::getErrorDatum($e->getMessage());
                }
            }
            return ResponseDatum::getSuccessDatum([
                'order' => $order
            ]);
        }
        return ResponseDatum::getErrorDatum('参数错误！');
    }

    public function actionOrders($uid)
    {
        $orderList = KushSaleOrder::find()
            ->where(['uid' => $uid])
            ->asArray()
            ->all();
        return ResponseDatum::getSuccessDatum([
            'orderList' => $orderList
        ]);
    }

}
