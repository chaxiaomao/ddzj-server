<?php

namespace backend\modules\Vip;

/**
 * vip module definition class
 */
class Module extends \yii\base\Module
{
    /**
     * {@inheritdoc}
     */
    public $controllerNamespace = 'backend\modules\Vip\controllers';

    /**
     * {@inheritdoc}
     */
    public function init()
    {
        parent::init();
        $this->modules = [
            'order' => [
                'class' => 'backend\modules\Vip\modules\Order\Module',
            ],
        ];
        // custom initialization code goes here
    }
}
