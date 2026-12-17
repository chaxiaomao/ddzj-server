<?php

namespace common\helpers;

use common\components\Flc\Dysms\Client;
use common\components\Flc\Dysms\Request\SendSms;
use DateTime;
use DateTimeZone;

class SiteHelper
{

    function getHost(){
        if(isset($_SERVER['HTTPS'])){
            $protocol = ($_SERVER['HTTPS'] && $_SERVER['HTTPS'] != "off") ? "https" : "http";
        }
        else{
            $protocol = 'http';
        }
        return $protocol . "://" . $_SERVER['HTTP_HOST'];
    }

    public static function isLaJiWeixin(){
        return true;
        // if ( strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger') !== false ) {
        //
        //     return true;
        //
        // }
        // return false;
    }

    public static function generateRandomString($length = 32)
    {
        $chars = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789";
        $str = "";
        for ($i = 0; $i < $length; $i++) {
            $str .= substr($chars, mt_rand(0, strlen($chars) - 1), 1);
        }
        return $str;
    }

    public static function toUTCTime($timestamp, $timeZoon = 'Asia/Shanghai')
    {

        // 使用 DateTime 对象进行判断

        try {
            $dateTime = new DateTime($timestamp);
            $dateTime->setTimezone(new DateTimeZone($timeZoon));
            // 格式化时间
            return $dateTime->format('Y-m-d H:i:s');
        } catch (\Exception $e) {

        }
        return null;
    }

    public static function formatBytes($bytes, $precision = 2)
    {
        $kilobyte = 1024;
        $megabyte = $kilobyte * 1024;
        $gigabyte = $megabyte * 1024;

        if ($bytes < $kilobyte) {
            return $bytes . ' B';
        } elseif ($bytes < $megabyte) {
            return round($bytes / $kilobyte, $precision) . ' KB';
        } elseif ($bytes < $gigabyte) {
            return round($bytes / $megabyte, $precision) . ' MB';
        } else {
            return round($bytes / $gigabyte, $precision) . ' GB';
        }
    }

    public function sendSMS($mobile_number, $code)
    {
        $config = [
            'accessKeyId' => 'LTAI5tAFCauDqpJMydUp4JJ1',
            'accessKeySecret' => 'r4NXlnjzjlMcIvrEcrckfZk1mgeWnv',
        ];

        $client = new Client($config);
        $sendSms = new SendSms;
        $sendSms->setPhoneNumbers($mobile_number);
        $sendSms->setSignName('山创网络科技');
        $sendSms->setTemplateCode('SMS_465105761');
        $sendSms->setTemplateParam(['code' => $code]);

        $client->execute($sendSms);
        // $response = $client->execute($sendSms);

        // $model = new SmsLog();
        // $model->mobile = $mobile_number;
        // $model->code = $code;
        // $model->response = json_encode($response, JSON_UNESCAPED_UNICODE);
        // $model->remark = '企业认证审核通知';
        //
        // $model->save();

    }

    public static function encryptJsonData($data, $key) {
        // Convert JSON data to string if necessary
        if (is_array($data) || is_object($data)) {
            $data = json_encode($data);
        }

        // Generate an initialization vector (IV)
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));

        // Encrypt the data
        $encrypted = openssl_encrypt($data, 'aes-256-cbc', $key, 0, $iv);

        // Encode encrypted data and IV for safe storage/transfer
        return base64_encode($encrypted . '::' . $iv);
    }

    public static function decryptJsonData($encryptedData, $key) {
        // Decode encrypted data
        list($encryptedData, $iv) = explode('::', base64_decode($encryptedData), 2);

        // Decrypt data
        $decrypted = openssl_decrypt($encryptedData, 'aes-256-cbc', $key, 0, $iv);

        // Decode JSON and check expiry
        return json_decode($decrypted, true);
        // $dataWithExpiry = json_decode($decrypted, true);

        // if (isset($dataWithExpiry['expiry']) && $dataWithExpiry['expiry'] >= time()) {
        //     return $dataWithExpiry;
        // }
        //
        // return null; // Data is expired or invalid
    }

    public static function curlPost($url, $data)
    {
        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

        $response = curl_exec($ch);
        // \Yii::info($response);

        if (curl_errno($ch)) {
            \Yii::info('cURL Error: ' . curl_error($ch));
            throw new \Exception(curl_error($ch), 0);
        }

        curl_close($ch);

        return json_decode($response, true);

    }


}