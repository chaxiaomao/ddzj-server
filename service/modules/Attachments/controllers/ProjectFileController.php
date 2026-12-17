<?php

namespace service\modules\Attachments\controllers;

use common\models\c2\entity\FileDownloadLog;
use common\rest\models\c2\statics\ResponseDatum;
use service\rest\controllers\AuthController;
use Yii;
use yii\web\Controller;
use common\models\c2\entity\EntityAttachment as EntityAttachments;


class ProjectFileController extends AuthController
{


    // public function actionDownload($id)
    // {
    //
    //     $this->setAuthUser();
    //     // /** @var FeUser $user */
    //     $user = Yii::$app->user->identity;
    //
    //     $fileModel = EntityAttachments::findOne($id);
    //
    //     $downloadLog = FileDownloadLog::findOne(['uid' => $user->id, 'posts_id' => $fileModel->entity_id]);
    //
    //     if ($user && $fileModel && $downloadLog) {
    //         $filePath = $fileModel->getStorePath();
    //         if (file_exists($filePath)) {
    //             return Yii::$app->response->sendFile($filePath, $fileModel->getFileName());
    //         }
    //     }
    // }

    public function actionDownload($file_access_key)
    {

        // $file_access_key = Yii::$app->request->get('file_access_key');

        $fileDownloadModel = FileDownloadLog::findOne(['access_key' => $file_access_key]);
        if ($fileDownloadModel) {
            if (time() < strtotime($fileDownloadModel->key_expiry)) {
                $fileModel = EntityAttachments::findOne($fileDownloadModel->attachment_id);
                if ($fileModel) {
                    $filePath = $fileModel->getFilelUrl();
                    return ResponseDatum::getSuccessDatum(['file_url' => '']);
                    // if (file_exists($filePath)) {
                    //     return Yii::$app->response->sendFile($filePath, $fileModel->getFileName());
                    // }
                }
            }
        }

        return ResponseDatum::getErrorDatum(null, ['msg' => Yii::t('app.c2', 'Open file fail.')]);
        // return $this->redirect(FRONTEND_BASE_URL . '/404');
    }


}
