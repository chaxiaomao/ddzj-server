<?php

namespace common\components\actions;

use common\models\c2\entity\EntityAttachment;
use Yii;
use yii\base\Action;
use yii\helpers\FileHelper;
use yii\web\HttpException;
use yii\web\Response;
use yii\web\UploadedFile;
use cza\base\vendor\widgets\plupload\ChunkUploader;

/**
 * handle upload upload images as attachemnts of the entity
 * AttachmentUploadAction class file.
 */
class FileUploadAction extends \cza\base\vendor\widgets\plupload\PluploadAction
{

    protected $_organizer;

    /**
     * @var string file input name.
     */
    public $inputName = 'files';

    /**
     * @var string the directory to store temporary files during conversion. You may use path alias here.
     * If not set, it will use the "plupload" subdirectory under the application runtime path.
     */
    public $tempPath = '@appimage/store/files';

    /**
     * @var integer the permission to be set for newly created cache files.
     * This value will be used by PHP chmod() function. No umask will be applied.
     * If not set, the permission will be determined by the current environment.
     */
    public $fileMode;

    /**
     * @var integer the permission to be set for newly created directories.
     * This value will be used by PHP chmod() function. No umask will be applied.
     * Defaults to 0775, meaning the directory is read-writable by owner and group,
     * but read-only for other users.
     */
    public $dirMode = 0775;

    /**
     * @var callable success callback with signature: `function($filename, $params)`
     */
    public $onComplete;
    public $attachementClass;
    public $entityClass;
    public $entityAttribute = 'album';

    /**
     * Initializes the action and ensures the temp path exists.
     */
    public function init()
    {
        parent::init();


        $this->_organizer = Yii::$app->czaHelper->folderOrganizer;
        Yii::$app->response->format = Response::FORMAT_JSON;

        ///  random uploaded file store into data-format-directory
        $this->tempPath = Yii::getAlias($this->tempPath) . DIRECTORY_SEPARATOR . date('Ymd');

        if (!is_dir($this->tempPath)) {
            FileHelper::createDirectory($this->tempPath, $this->dirMode, true);
        }
    }

    /**
     * Runs the action.
     * This method displays the view requested by the user.
     * @throws HttpException if the view is invalid
     */
    public function run()
    {
        $uploadedFiles = UploadedFile::getInstancesByName($this->inputName);
        $params = Yii::$app->request->getBodyParams();

        /// store dir
        $storePath = Yii::$app->params['config']['upload']['storePath'];
        $storePath = Yii::getAlias($storePath);
        $accessUrl = Yii::$app->params['config']['upload']['accessUrl'];

        $fails = [];
        $success = [];

        foreach ($uploadedFiles as $i => $uploadedFile) {
            $filePath = $this->getUnusedPath($this->tempPath . DIRECTORY_SEPARATOR . $uploadedFile->name);
            $isUploadComplete = ChunkUploader::process($uploadedFile, $filePath);
            if ($isUploadComplete) {
                $logic_path = str_replace($storePath, '', $filePath);
                $model = new EntityAttachment();
                $model->loadDefaultValues();
                $url = $accessUrl . $logic_path;
                $model->setAttributes([
                    // 'name' => pathinfo($filePath, PATHINFO_FILENAME),
                    'name' => $uploadedFile->name,
                    'entity_id' => 0,
                    'entity_class' => '',
                    'entity_attribute' => '',
                    'hash' => md5(microtime(true) . $filePath),
                    'size' => filesize($filePath),
                    'content' => "",
                    'url' => $url,
                    'extension' => $uploadedFile->type,
                    'mime_type' => FileHelper::getMimeType($filePath),
                    'logic_path' => $logic_path,
                ]);
                if (!$model->save()) {
                    $fails[$uploadedFile->name] = $model->errors;
                }
                $success[] = $url;
            } else {
                $fails[$uploadedFile->name] = '上传失败';
            }
        }

        if (empty($fails)) {
            if ($this->onComplete) {
                return call_user_func($this->onComplete, $success, $params);
            }
        } else {
            return [
                'filename' => $fails,
                'params' => $params,
            ];
        }

        return null;
    }

    /**
     * Returns an unused file path by adding a filename suffix if necessary.
     * @param string $path
     * @return string
     */
    protected function getUnusedPath($path)
    {
        $newPath = $path;
        $info = self::path_info($path);

        // $info = pathinfo($path);
        // print_r($info);

        $suffix = 1;

        while (file_exists($newPath)) {
            // $newPath = $info['dirname'] . DIRECTORY_SEPARATOR . "{$info['filename']}_{$suffix}";
            $newPath = DIRECTORY_SEPARATOR . $info['dirname'] . "{$info['filename']}_{$suffix}";
            if (isset($info['extension'])) {
                $newPath .= ".{$info['extension']}";
            }
            $suffix++;
        }
        return $newPath;
    }

    /**解决pathinfo()中文乱码
     * @param $filepath string 含名称
     * @return array
     */
    public static function path_info($filepath)
    {
        $path_info = array();
        $path_info ['dirname'] = trim(substr($filepath, 0, strrpos($filepath, '/')), "/") . "/";
        $path_info ['basename'] = trim(substr($filepath, strrpos($filepath, '/')), "/");
        $path_info ['extension'] = substr(strrchr($filepath, '.'), 1);
        $path_info ['filename'] = trim(substr($path_info['basename'], 0, strrpos($path_info ['basename'], '.')), "/");
        return $path_info;
    }

}
