<?php

namespace backend\modules\Promo;

/**
 * promo module definition class
 */
class Module extends \yii\base\Module
{
    /**
     * {@inheritdoc}
     */
    public $controllerNamespace = 'backend\modules\Promo\controllers';

    /**
     * {@inheritdoc}
     */
    public function init()
    {
        parent::init();
        $this->modules = [
            'code' => [
                'class' => 'backend\modules\Promo\modules\Code\Module',
            ],
        ];
        // custom initialization code goes here
    }
}
