<?php

/**
 *
 * User: guo
 * Date: 2019-08-19
 */


namespace console\controllers;


use common\models\c2\entity\Posts;
use yii\console\Controller;
use yii\helpers\FileHelper;

class SitemapBaiduController extends Controller
{
    //文章xml檔案名
    public $article_file_name = 'baidmb_article_';
    //問答xml檔案名
    public $question_file_name = 'baidmb_question_';

    //sitemap類型
    public $dataType = [
        'article',
        'question',
    ];

    //索引檔案名
    public $index_file_name = 'baidmb.xml';
    //檔案目錄
    public $base_dir;
    //cdn位址
    public $cdn_url_prefix;
    //PC端位址
    public $pc_host = 'https://www.demo.net/';
    //M端位址
    public $m_host = 'https://m.demo.net/';
    //每頁查詢資料量
    public $page_size = 1000;

    //檔案大小，10M
    public $max_file_size = 10485760;
    //每個檔案最大連結數
    public $max_url_count = 10;

    /**
     * 初始化
     * Author: guo
     * Date: 2019-08-19
     */
    public function init()
    {
        date_default_timezone_set('PRC');
        // $this->base_dir = rtrim(\Yii::$app->params['upload_dir'], '/') . '/mobile/baidu_sitemap/';
        $this->base_dir = \Yii::getAlias('@frontend/web');
        // $this->cdn_url_prefix = rtrim(\Yii::$app->params['cdn_url_prefix'], '/');
    }

    /**
     * 初始化xml檔案儲存目錄
     * Author: guo
     * Date: 2019-08-19
     */
    public function initDir()
    {
        $savePath = rtrim($this->base_dir, '/');

        //建立目錄
        if (!is_dir($savePath)) {
            FileHelper::createDirectory($savePath, 0777, true);
        }
        //判斷目錄是否可寫
        if (!is_writable($savePath)) {
            $this->stderr($savePath . "目錄沒有寫的權限");
        }
    }

    /**
     * 格式化記憶體使用機關
     * Author: guo
     * Date: 2019-08-19
     * @param $size
     * @return string
     */
    private function convert($size)
    {
        $unit = array('b', 'kb', 'mb', 'gb', 'tb', 'pb');

        return round($size / pow(1024, ($i = floor(log($size, 1024)))), 2) . ' ' . $unit[$i];
    }

    /**
     * 建立站點地圖
     * Author: guo
     * Date: 2019-08-19
     * @param $dataType
     * @param $filename
     */
    private function buildXml($dataType, $filename)
    {
        $mem_start = memory_get_usage(true);
        echo "初始使用記憶體：" . $this->convert($mem_start) . "\n";
        $time_start = microtime(true);
        //初始化目錄
        $this->initDir();

        //資料集合，如果資料量大，需要設定合理記憶體
        $list = [];

        //接口分頁數
        $page = 1;
        //每個xml檔案包含資料量計數器
        $eachFileCount = 0;
        //檔案号碼
        $fileNo = 1;

        do {
            $dataCount = 0;
            $functionName = 'get' . ucfirst($dataType) . 'Data';

            $data = $this->$functionName($page, $this->page_size);

            //讀取詳情資料
            if (!empty($data)) {
                $dataCount = count($data);
                foreach ($data as $v) {

                    if ($eachFileCount < $this->max_url_count) {
                        $list[$fileNo][] = $v;
                        $eachFileCount++;
                    } else {
                        $this->createXmlFile($list[$fileNo], $filename . $fileNo . '.xml');
                        unset($list[$fileNo]);
                        $eachFileCount = 0;
                        $fileNo++;
                        $list[$fileNo][] = $v;
                    }

                    usleep(50);
                }
                echo "處理" . $dataType . "第{$page}頁資料\n";
                $page++;
            } else {
                //已經沒有資料了
                $dataCount = 0;
                break;
            }

        } while ($dataCount > 0);

        //循環建立xml
        foreach ($list as $k => $v) {
            $this->createXmlFile($v, $filename . $k . '.xml');
        }

        //更新索引檔案
        $this->buildIndexXml();

        $time_end = microtime(true);
        $mem_end = memory_get_usage(true);
        $mem_end = $this->convert($mem_end);
        $mem_peak = memory_get_peak_usage(true);
        $mem_peak = $this->convert($mem_peak);
        echo "峰值：" . $mem_peak . " 記憶體：" . $mem_end . " 耗時：" . round(($time_end - $time_start) / 60, 2) . "分鐘\n";
    }

    /**
     * 建立文章站點地圖
     * Author: guo
     * Date: 2019-08-19
     */
    public function actionBuildArticle()
    {
        $this->buildXml('article', $this->article_file_name);
    }

    /**
     * 建立問答站點地圖
     * Author: guo
     * Date: 2019-08-19
     */
    public function actionBuildQuestion()
    {
        $this->buildXml('question', $this->question_file_name);
    }

    /**
     * 建立xml檔案
     * Author: guo
     * Date: 2019-08-19
     * @param $lists
     * @param $filename
     */
    public function createXmlFile($lists, $filename)
    {
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;//格式化輸出格式
        $document = $dom->createElement('urlset');
        $document->setAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $document->setAttribute('xmlns:mobile', 'http://www.baidu.com/schemas/sitemap-mobile/1/');

        foreach ($lists as $data) {
            //m端URL
            if (!empty($data['m_url'])) {
                $item_m = $dom->createElement('url');

                $loc = $dom->createElement('loc');
                $loc_text = $dom->createTextNode($data['m_url']);
                $loc->appendChild($loc_text);
                $item_m->appendChild($loc);

                $mobile = $dom->createElement('mobile:mobile');
                $mobile->setAttribute('type', 'mobile');
                $item_m->appendChild($mobile);

                $changefreq = $dom->createElement('changefreq');
                $changefreq_text = $dom->createTextNode('daily');
                $changefreq->appendChild($changefreq_text);
                $item_m->appendChild($changefreq);

                $priority = $dom->createElement('priority');
                $priority_text = $dom->createTextNode('0.8');
                $priority->appendChild($priority_text);
                $item_m->appendChild($priority);

                $document->appendChild($item_m);
            }


            //PC端URL
            if (!empty($data['pc_url'])) {
                $item_pc = $dom->createElement('url');

                $loc = $dom->createElement('loc');
                $loc_text = $dom->createTextNode($data['pc_url']);
                $loc->appendChild($loc_text);
                $item_pc->appendChild($loc);

                $changefreq = $dom->createElement('changefreq');
                $changefreq_text = $dom->createTextNode('daily');
                $changefreq->appendChild($changefreq_text);
                $item_pc->appendChild($changefreq);

                $priority = $dom->createElement('priority');
                $priority_text = $dom->createTextNode('0.8');
                $priority->appendChild($priority_text);
                $item_pc->appendChild($priority);

                $document->appendChild($item_pc);
            }

        }

        $dom->appendChild($document);
        //儲存xml檔案
        $savePath = rtrim($this->base_dir, '/');

        $filePath = $savePath . "/" . $filename;
        //删除上次生成的資料檔案
        if (file_exists($filePath)) {
            unlink($filePath);
        }

        $dom->save($filePath);
        $this->stdout(date("Y-m-d H:i:s") . ' ' . $filename . '生成完畢' . "\n");
    }

    /**
     * 格式化URL
     * Author: guo
     * Date: 2019-08-19
     * @param $id
     * @param $hash_id
     * @param $dataType
     * @param $platform
     * @param bool $isMip
     * @return string
     */
    private function formatUrl($hash_id, $dataType, $platform, $isMip = false)
    {
        $host = '';
        if ($platform == 'pc') {
            $host = $this->pc_host;
        } elseif ($platform == 'm') {
            $host = $this->m_host;
        }

        if ($isMip && $platform == 'm') {
            $host = rtrim($host, '/') . '/mip/';
        } else {
            $host = rtrim($host, '/') . '/';
        }

        $type = '';
        //修改資料類型
        switch ($dataType) {
            //文章
            case 'article':
                $type = 'article';
                //加密文章id
                break;

            //問答
            case 'question':
                $type = 'question';
                //加密問答id
                break;

        }

        return $host . $type . '/' . $hash_id . '.html';
    }

    /**
     * 建立索引檔案
     * Author: guo
     * Date: 2019-08-19
     */
    private function buildIndexXml()
    {
        $savePath = rtrim($this->base_dir, '/');
        $filePath = $savePath . '/' . $this->index_file_name;
        if (file_exists($filePath)) {
            unlink($filePath);
        }

        //周遊目錄下的資料檔案，擷取檔案路徑，修改時間
        $list = $this->scanDirFile($savePath);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;//格式化輸出格式
        $sitemapindex = $dom->createElement('sitemapindex');

        foreach ($list as $v) {
            $sitemap = $dom->createElement('sitemap');

            $loc = $dom->createElement('loc');
            $loc_text = $dom->createTextNode($v['url']);
            $loc->appendChild($loc_text);
            $sitemap->appendChild($loc);

            $lastmod = $dom->createElement('lastmod');
            $lastmod_text = $dom->createTextNode(date('Y-m-d H:i:s', $v['lastmtime']));
            $lastmod->appendChild($lastmod_text);
            $sitemap->appendChild($lastmod);

            $sitemapindex->appendChild($sitemap);
        }
        $dom->appendChild($sitemapindex);
        $dom->save($filePath);
        $this->stdout(date("Y-m-d H:i:s") . ' ' . $this->index_file_name . '生成完畢' . "\n");
    }

    /**
     * 掃描目錄下的檔案
     * Author: guo
     * Date: 2019-08-19
     * @param $dir
     * @return array
     */
    private function scanDirFile($dir)
    {
        $result = [];
        $host = $this->cdn_url_prefix;

        $hd = opendir($dir);
        while ($file = readdir($hd)) {
            if (is_file($dir . '/' . $file) && $file != $this->index_file_name && !strpos($file, 'log')) {
                $tmp['url'] = rtrim($host, '/') . '/' . $file;
                $tmp['lastmtime'] = filemtime($dir . '/' . $file);
                $result[] = $tmp;
            }
        }

        return $result;
    }

    /**
     * 擷取文章啟用狀态資料
     * Author: guo
     * Date: 2019-08-19
     * @param $page
     * @param $pageSize
     * @return array
     */
    private function getArticleData($page, $pageSize)
    {
        $result = [];
        //擷取音頻分頁資料
        $articleModel = new Posts();
        //參數
        $params = [
            'field' => [
                'id',
                'hash_id',
            ],
            'page' => $page,
            'pageSize' => $pageSize,
            'status' => 1,//稽核通過
        ];

        // $list = $articleModel->getListData($params);
        $list = Posts::find()->where(['status' => 1])->asArray()->all();

        foreach ($list as $v) {
            $tmp = [
                'pc_url' => $this->formatUrl($v['id'], $v['id'], 'article', 'pc'),
                'm_url' => $this->formatUrl($v['id'], $v['id'], 'article', 'm'),
                // 'pc_url' => $this->formatUrl($v['article_id'], $v['hash_id'], 'article', 'pc'),
                // 'm_url' => $this->formatUrl($v['article_id'], $v['hash_id'], 'article', 'm'),
                'lastmod' => date('Y-m-d')
            ];
            $result[] = $tmp;
        }

        return $result;
    }

    /**
     * 擷取問答啟用狀态資料
     * Author: guo
     * Date: 2019-08-19
     * @param $page
     * @param $pageSize
     * @return array
     */
    private function getQuestionData($page, $pageSize)
    {
        $result = [];
        //擷取音頻分頁資料
        $questionModel = new Question();
        //參數
        $params = [
            'field' => [
                'question_id',
                'hash_id',
            ],
            'page' => $page,
            'pageSize' => $pageSize,
            'status' => 2,//稽核通過
        ];

        $list = $questionModel->getListData($params);

        foreach ($list as $v) {
            $tmp = [
                'pc_url' => $this->formatUrl($v['question_id'], $v['hash_id'], 'question', 'pc'),
                'm_url' => $this->formatUrl($v['question_id'], $v['hash_id'], 'question', 'm'),
                'lastmod' => date('Y-m-d')
            ];
            $result[] = $tmp;
        }

        return $result;
    }


}