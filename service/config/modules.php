<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2019/3/22
 * Time: 15:47
 */

return [
    'attachments' => [
        'class' => 'service\modules\Attachments\Module',
    ],

    'wechat' => [
        'class' => 'service\modules\Wechat\Module',
    ],

    'engineerings' => [
        'class' => 'service\modules\Engineerings\Module',
    ],
    'information' => [
        'class' => 'service\modules\Engineerings\Module',
    ],
    'user' => [ 'class' => 'service\modules\User\Module',],
    'posts' => [
        'class' => 'service\modules\Posts\Module',
    ],
    'company' => [
        'class' => 'service\modules\Company\Module',
    ],
];