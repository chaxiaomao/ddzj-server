<?php
return [
    /*  CZA Public Service Modules, Begin ** */
    // 'attachments' => [
    //     'class' => 'cza\base\modules\Attachments\Module',
    // ],
    'tree' => [
        'class' => 'cza\base\modules\Tree\Module',
    ],
    /*  CZA Public Service Modules, End ** */
    'gridview' => [
        'class' => 'kartik\grid\Module',
        'downloadAction' => '/attachments/export/download',
    ],
    /*
     * Frontend main modules
     */
    'blind_box_party' => ['class' => 'frontend\modules\BlindBoxParty\Module'],
    'settings' => ['class' => 'frontend\modules\Settings\Module'],
    'user' => [ 'class' => 'frontend\modules\User\Module',],

];
