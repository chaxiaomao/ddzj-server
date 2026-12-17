<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\User $user */

?>
<div class="password-reset">
    <p>Hello <?= Html::encode($email) ?>,</p>

    <p>You password reset code is: <?= $code ?></p>

</div>
