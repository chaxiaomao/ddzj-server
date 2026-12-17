<?php

namespace backend\modules\Admin\components;

use yii\web\AssetBundle;

/**
 * Description of AnimateAsset
 *
 * @author Misbahul D Munir <misbahuldmunir@gmail.com>
 * @since 2.5
 */
class AdminAsset extends AssetBundle
{
    /**
     * @inheritdoc
     */
    public $sourcePath = '@app/modules/Admin/assets';
    /**
     * @inheritdoc
     */
    public $css = [
        'bulma.min.css',
    ];

}
