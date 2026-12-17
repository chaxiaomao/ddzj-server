<?php

namespace backend\modules\CommonResource;

/**
 * common-resource module definition class
 */
class Module extends \yii\base\Module
{
    /**
     * {@inheritdoc}
     */
    public $controllerNamespace = 'backend\modules\CommonResource\controllers';

    /**
     * {@inheritdoc}
     */
    public function init()
    {
        parent::init();
        $this->modules = [
            'config' => [
                'class' => 'backend\modules\CommonResource\modules\Config\Module',
            ],
            'attachment' => [
                'class' => 'backend\modules\CommonResource\modules\Attachment\Module',
            ],
            'country' => [
                'class' => 'backend\modules\CommonResource\modules\Country\Module',
            ],
            'region' => [
                'class' => 'backend\modules\CommonResource\modules\Region\Module',
            ],
            'c2-log' => [
                'class' => 'backend\modules\CommonResource\modules\C2Log\Module',
            ],
        ];
        // custom initialization code goes here
    }
}
