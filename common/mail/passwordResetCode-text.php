<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\User $user */

?>
Hello <?= Html::encode($user->username) ?>,

You password reset code is: <?= $code ?>
