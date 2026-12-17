<?php

return [
    //    '/authorize' => 'site/authorize',
    //    '/authorize-wechat' => 'site/authorize-wechat',

    //// site
    'search' => 'site/search',
    'rule' => 'site/rule',
    'help' => 'site/help',
    'about-us' => 'site/about',
    // 'chat' => 'site/chat',
    'comingsoon' => 'site/comingsoon',
    'bindphone' => 'site/bind-phone',

    /// 项目附件
    'api/v1/attachments/project-file/<file_access_key:[\w\-]+>' => 'api/v1/attachments/project-file/download',
    'api/v2/project-file/<file_access_key:[\w\-]+>' => 'api/v2/project-file/download',

    /// vip
    'vip' => 'vip/default/index',

    //// 用户
    'user/signup-email' => 'user/default/signup-email',
    // 'user/email/verify' => 'user/default/verify-email',
    'user/<action:[\w\-]+>' => 'user/default/<action>',


    /// 信息公告
    'engineerings/stage-upload-bids/<id:[\w\-]+>' => 'engineerings/default/stage-upload-bids',
    'engineerings/apply/<id:[\w\-]+>' => 'engineerings/default/apply',
    'engineerings/join/<id:[\w\-]+>' => 'engineerings/default/join',
    ['pattern' => 'engineerings/<id:[\w\-]+>', 'route' => 'engineerings/default/detail', 'suffix' => '.html'],
    ['pattern' => 'engineerings/<id:[\w\-]+>', 'route' => 'engineerings/default/detail'],

    /// 企业
    ['pattern' => 'companys/<id:[\w\-]+>', 'route' => 'companys/default/detail'],
    ['pattern' => 'companys/<id:[\w\-]+>', 'route' => 'companys/default/detail', 'suffix' => '.html'],

    /// 投资咨询
    ['pattern' => 'projects/<id:[\w\-]+>', 'route' => 'projects/default/detail', 'suffix' => '.html'],
    ['pattern' => 'projects/<id:[\w\-]+>', 'route' => 'projects/default/detail'],

    /// 新闻
    'news/create' => 'news/default/create',
    ['pattern' => 'news/<id:[\w\-]+>', 'route' => 'news/default/detail'],
    ['pattern' => 'news/<id:[\w\-]+>', 'route' => 'news/default/detail', 'suffix' => '.html'],

    //// 投资咨询
    'investment' => 'projects/default/index',
    ['pattern' => 'investment/<id:[\w\-]+>', 'route' => 'projects/default/detail', 'suffix' => '.html'],

    /// 信息公告
    'information' => 'engineerings/default/index',
    ['pattern' => 'information/<id:[\w\-]+>', 'route' => 'engineerings/default/detail', 'suffix' => '.html'],
    ['pattern' => 'information/<id:[\w\-]+>', 'route' => 'engineerings/default/detail'],
    'information/stage-upload-bids/<id:[\w\-]+>' => 'engineerings/default/stage-upload-bids',
    'information/apply/<id:[\w\-]+>' => 'engineerings/default/apply',
    'information/join/<id:[\w\-]+>' => 'engineerings/default/join',

    /// 推广
    'promo/invite/<code:[\w\-]+>' => 'promo/default/invite',
    'promo/customer-promo' => 'promo/default/customer-promo',
    'promo/know' => 'promo/default/know',
];
