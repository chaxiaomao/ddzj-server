<?php

/** @var yii\web\View $this */
/** @var common\models\User $user */

// $verifyLink = Yii::$app->urlManager->createAbsoluteUrl(['site/verify-email', 'token' => $user->password_reset_token]);
$verifyLink = FRONTEND_BASE_API . '/user/verify-email-page?token=' . $user->verification_token;
?>
Hello <?= $user->username ?>,

Follow the link below to verify your email:

<?= $verifyLink ?>
