<?php

namespace service\modules\Attachments\controllers;

use common\helpers\SiteHelper;
use common\models\c2\entity\EntityAttachment as EntityAttachments;
use common\models\c2\entity\FeUser;
use common\models\c2\entity\FileDownloadLog;
use common\models\c2\entity\Posts;
use common\models\c2\entity\UnlockPosts;
use common\rest\models\c2\statics\ResponseDatum;
use cza\base\models\statics\EntityModelStatus;
use service\rest\controllers\AuthController;
use Yii;
use yii\web\Controller;
use yii\web\Response;

/**
 * Default controller for the `attachments` module
 */
class DefaultController extends AuthController
{


    public function actionPreCheck($id)
    {
        $entityModel = EntityAttachments::findOne($id);

        if ($entityModel) {
            $unlockPosts = UnlockPosts::findOne(['uid' => Yii::$app->user->id, 'posts_id' => $entityModel->entity_id]);
            if ($unlockPosts) {
                $file_access_key = bin2hex(openssl_random_pseudo_bytes(16));
                $model = new FileDownloadLog();
                $model->posts_id = $unlockPosts->posts_id;
                $model->uid = $unlockPosts->uid;
                $model->attachment_id = $id;
                $model->cost_num = 0;
                $model->access_key = $file_access_key;
                $model->key_expiry = date('Y-m-d H:i:s', (time() + 60));
                $model->memo = '';
                $model->status = EntityModelStatus::STATUS_ACTIVE;
                if ($model->save()) {
                    return ResponseDatum::getSuccessDatum([
                        'file_access_key' => $file_access_key,
                        'download_url' => FRONTEND_BASE_API . '/api/v1/attachments/project-file/' . $file_access_key,
                    ]);
                }
            }
        }
        return ResponseDatum::getErrorDatum();

    }

    public function actionUnlock($posts_id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        /** @var FeUser $user */
        $user = Yii::$app->user->identity;

        $postsModel = Posts::findOne($posts_id);

        if (!Yii::$app->user->isVip()) {
            // $this->addDownloadLog($user, $fileModel, Yii::t('app.c2', 'You do not have permission to download project files'));
            return ResponseDatum::getErrorDatum(null, ['msg' => Yii::t('app.c2', 'You do not have permission to download project files')]);
        }

        if (!$postsModel) {
            // $this->addDownloadLog($user, $fileModel, Yii::t('app.c2', 'File not found'));
            return ResponseDatum::getErrorDatum(null, ['msg' => Yii::t('app.c2', 'File not found')]);
        }

        $unlockPosts = UnlockPosts::findOne(['uid' => $user->id, 'posts_id' => $postsModel->id]);

        if ($unlockPosts) {
            return ResponseDatum::getSuccessDatum(['file_download_limit' => $user->file_download_limit]);
        }

        if (empty($unlockPosts) && ($user->file_download_limit <= 0)) {
            return ResponseDatum::getErrorDatum(null, ['msg' => Yii::t('app.c2', 'Sorry, you do not have enough downloads.')]);
        }

        $cost_num = 1;

        $model = new UnlockPosts();
        $model->posts_id = $postsModel->id;
        $model->uid = $user->id;
        $model->cost_num = $cost_num;
        $model->memo = '';
        $model->status = EntityModelStatus::STATUS_ACTIVE;
        if ($model->save()) {
            $user->updateCounters(['file_download_limit' => -($cost_num)]);
            return ResponseDatum::getSuccessDatum(['file_download_limit' => $user->file_download_limit]);
        }

        return ResponseDatum::getErrorDatum(null, ['msg' => $model->errors]);
    }


}
