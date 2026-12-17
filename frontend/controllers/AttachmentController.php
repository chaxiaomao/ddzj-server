<?php
namespace frontend\controllers;

use common\models\c2\entity\EntityAttachmentImage;
use common\rest\controllers\AuthController;
use common\rest\models\c2\statics\ResponseDatum;
use cza\base\models\ActiveRecord;
use cza\base\modules\Attachments\ModuleTrait;
use service\models\c2\search\PostsSearch;
use frontend\models\ResendVerificationEmailForm;
use frontend\models\VerifyEmailForm;
use Yii;
use yii\base\Exception;
use yii\base\InvalidArgumentException;
use yii\helpers\FileHelper;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use common\models\LoginForm;
use frontend\models\PasswordResetRequestForm;
use frontend\models\ResetPasswordForm;
use frontend\models\SignupForm;
use frontend\models\ContactForm;
use yii\web\HttpException;

/**
 * Site controller
 */
class AttachmentController extends \frontend\rest\controllers\AuthController
{

    use ModuleTrait;

    public $owner;

    public function actionUpload()
    {
        if (is_null($modelClass = \Yii::$app->request->post('entityModelClass'))) {
            throw new HttpException(404, Yii::t('cza', "Parameter 'entityModelClass' is required!"));
        }
        if (is_null($attribute = \Yii::$app->request->post('attribute'))) {
            throw new HttpException(404, Yii::t('cza', "Parameter 'attribute' is required!"));
        }

        if (empty($id = \Yii::$app->request->post('id'))) {
            throw new HttpException(404, Yii::t('cza', "Parameter 'id' is required!"));
        }

        $model = $modelClass::find()->where(['id' => $id,])->one();

        if (empty($model)) {
            throw new HttpException(404, Yii::t('cza', "Model error!"));
        }

        // if (empty($id = \Yii::$app->request->post('id'))) {
        //     /** @var ActiveRecord $model */
        //     $model = new $modelClass();
        // } else {
        //     $model = $modelClass::find()->where(['id' => $id,])->one();
        // }
        $model->scenario = ActiveRecord::SCENARIO_UPLOAD;
        if ($model->save()) {
            // $model->trigger(ActiveRecord::EVENT_AFTER_UPDATE);
            return ResponseDatum::getSuccessDatum();
        }
        return ResponseDatum::getErrorDatum();
    }

    public function actionUpload64()
    {
        if (is_null($modelClass = \Yii::$app->request->post('entityModelClass'))) {
            throw new HttpException(404, Yii::t('cza', "Parameter 'entityModelClass' is required!"));
        }
        if (is_null($attribute = \Yii::$app->request->post('attribute'))) {
            throw new HttpException(404, Yii::t('cza', "Parameter 'attribute' is required!"));
        }

        if (empty($id = \Yii::$app->request->post('id'))) {
            throw new HttpException(404, Yii::t('cza', "Parameter 'id' is required!"));
        }

        $model = $modelClass::find()->where(['id' => $id,])->one();

        if (empty($model)) {
            throw new HttpException(404, Yii::t('cza', "Model error!"));
        }

        $this->owner = $model;

        if (empty($base64_string = \Yii::$app->request->post('base64_string'))) {
            throw new HttpException(404, Yii::t('cza', "Parameter 'file' is required!"));
        }

        try {
            $file = $this->saveBase64File($base64_string);
            if ($file) {
                $this->attachFile($file, $attribute);
                return ResponseDatum::getSuccessDatum($model);
            }
        } catch (\Exception $exception) {
            return ResponseDatum::getSuccessDatum($model);
        }

        return ResponseDatum::getErrorDatum();
    }

    public function saveBase64File($base64_string)
    {
        //usage:  if( substr( $img_src, 0, 5 ) === "data:" ) {  $filename=save_base64_image($base64_image_string, $output_file_without_extentnion, getcwd() . "/application/assets/pins/$user_id/"); }
        //
        //data is like:    data:image/png;base64,xxx
        $splited = explode(',', substr($base64_string, 5), 2);
        $mime = $splited[0];
        $data = $splited[1];
        $mime_split_without_base64 = explode(';', $mime, 2);
        $mime_split = explode('/', $mime_split_without_base64[0], 2);

        $userTempDir = $this->getModule()->getUserDirPath();
        $output_file = $userTempDir . time();

        if (count($mime_split) == 2) {
            $extension = $mime_split[1];
            if ($extension == 'jpeg') $extension = 'jpg';
            //if($extension=='javascript')$extension='js';
            //if($extension=='text')$extension='txt';
            $output_file_with_extension = $output_file . '.' . $extension;
            file_put_contents($output_file_with_extension, base64_decode($data));
            return $output_file_with_extension;
        }
        return null;
    }

    /**
     * @param $filePath string
     * @param $owner
     * @return bool|File
     * @throws Exception
     * @throws \yii\base\InvalidConfigException
     */
    public function attachFile($filePath, $attribute, $extras = [])
    {
        $owner = $this->owner;
        if (empty($owner->id)) {
            throw new Exception('Parent model must have ID when you attaching a file');
        }
        if (!\file_exists($filePath)) {
            throw new Exception("File {$filePath} not exists");
        }

        $fileHash = md5(microtime(true) . $filePath);
        $fileType = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $newFileName = "{$fileHash}.{$fileType}";

        $fileDirPath = $this->getModule()->getFileDirPath($fileHash, $owner);
        $newFilePath = $fileDirPath . DIRECTORY_SEPARATOR . $newFileName;

        if (!copy($filePath, $newFilePath)) {
            throw new Exception("Cannot copy file! {$filePath}  to {$newFilePath}");
        }
        $file = new EntityAttachmentImage();
        if (isset($this->attributesDefinition[$attribute]['enableVersions'])) {
            $file->setEnableVersions($this->attributesDefinition[$attribute]['enableVersions']);
        }

        $file->loadDefaultValues();
        $file->setAttributes([
            'name' => pathinfo($filePath, PATHINFO_FILENAME),
            'entity_id' => $owner->id,
            'entity_class' => $this->getEntityClass(),
            'entity_attribute' => $attribute,
            'hash' => $fileHash,
            'size' => filesize($filePath),
            'content' => isset($extras['content']) ? $extras['content'] : "",
            'extension' => $fileType,
            'mime_type' => FileHelper::getMimeType($filePath),
            'logic_path' => $this->getModule()->getFileLogicPath($fileHash, $owner),
        ]);

        if ($file->save()) {
            @\unlink($filePath);
            rmdir(dirname($filePath));
            return $file;
        } else {
            return false;
        }
    }

    public function getEntityClass()
    {
        return empty($this->config['entity_class']) ? $this->owner->className() : $this->config['entity_class'];
    }
}
