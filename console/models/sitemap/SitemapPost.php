<?php
namespace console\models\sitemap;

use cza\base\models\statics\EntityModelStatus;
use Yii;
use yii\helpers\Url;
use common\models\c2\entity\Posts;
use console\components\demi\sitemap\interfaces\Basic;
use console\components\demi\sitemap\interfaces\GoogleAlternateLang;
use console\components\demi\sitemap\interfaces\GoogleImage;

class SitemapPost extends Posts implements Basic
{
    /**
     * Handle materials by selecting batch of elements.
     * Increase this value and got more handling speed but more memory usage.
     *
     * @var int
     */
    public $sitemapBatchSize = 10;
    /**
     * List of available site languages
     *
     * @var array [langId => langCode]
     */
    public $sitemapLanguages = [
        // 'en',
        // 'ru-RU',
    ];
    /**
     * If TRUE - Yii::$app->language will be switched for each sitemapLanguages and restored after.
     *
     * @var bool
     */
    public $sitemapSwithLanguages = true;

    /* BEGIN OF Basic INTERFACE */

    /**
     * @inheritdoc
     */
    public function getSitemapItems($lang = null)
    {
        // Add to sitemap.xml links to regular pages
        return [
            // site/index
            [
                'loc' => Url::to(['/', 'language' => $lang]),
                'lastmod' => time(),
                'changefreq' => static::CHANGEFREQ_DAILY,
                'priority' => static::PRIORITY_10,
                'alternateLinks' => [
                    // 'en' => Url::to(['/site/index', 'lang' => 'en']),
                    // 'ru' => Url::to(['/site/index', 'lang' => 'ru']),
                ],
            ],
            [
                'loc' => Url::to(['/information']),
                'lastmod' => time(),
                'changefreq' => static::CHANGEFREQ_WEEKLY,
                'priority' => static::PRIORITY_10,
                'alternateLinks' => [
                    // 'en' => Url::to(['/site/index', 'lang' => 'en']),
                    // 'ru' => Url::to(['/site/index', 'lang' => 'ru']),
                ],
            ],
            [
                'loc' => Url::to(['/investment']),
                'lastmod' => time(),
                'changefreq' => static::CHANGEFREQ_WEEKLY,
                'priority' => static::PRIORITY_10,
                'alternateLinks' => [
                    // 'en' => Url::to(['/site/index', 'lang' => 'en']),
                    // 'ru' => Url::to(['/site/index', 'lang' => 'ru']),
                ],
            ],
            [
                'loc' => Url::to(['/news']),
                'lastmod' => time(),
                'changefreq' => static::CHANGEFREQ_WEEKLY,
                'priority' => static::PRIORITY_10,
                'alternateLinks' => [
                    // 'en' => Url::to(['/site/index', 'lang' => 'en']),
                    // 'ru' => Url::to(['/site/index', 'lang' => 'ru']),
                ],
            ],
            // ... you can add more regular pages if needed, but I recommend
            // separate pages related only for current model class
        ];
    }

    /**
     * @inheritdoc
     */
    public function getSitemapItemsQuery($lang = null)
    {
        // Base select query for current model
        // return static::find()
        //     ->select(['id', 'post_title', 'published_at', 'updated_at'])
        //     // ->where(['status' => EntityModelStatus::STATUS_ACTIVE])
        //     ->orderBy(['published_at' => SORT_DESC]);
        $time = time();
        $time1 = date('Y-m-d 00:00:00', ($time - (3600 * 24 * 90)));
        $time2 = date('Y-m-d 23:59:59', ($time + (3600 * 24 * 7)));
        return static::find()
            ->select(['id'])
            ->where(['between', 'created_at', $time1, $time2])
            ->orderBy(['id' => SORT_DESC]);
    }

    /**
     * @inheritdoc
     */
    public function getSitemapLoc($lang = null)
    {
        // Return absolute url to Post model view page
        // return Url::to(['/post/view', 'id' => $this->id], true);
        // return Url::to([$this->getPostsUrl()], true);
        return $this->getPostsLinkV2();
    }

    /**
     * @inheritdoc
     */
    public function getSitemapLastmod($lang = null)
    {
        return $this->updated_at;
    }

    /**
     * @inheritdoc
     */
    public function getSitemapChangefreq($lang = null)
    {
        return static::CHANGEFREQ_WEEKLY;
    }

    /**
     * @inheritdoc
     */
    public function getSitemapPriority($lang = null)
    {
        return static::PRIORITY_8;
    }

    /* END OF Basic INTERFACE */
    /* BEGIN OF GoogleImage INTERFACE */

    /**
     * @inheritdoc
     *
     * @param self $material
     */
    public function getSitemapMaterialImages($material, $lang = null)
    {
        // List of Post related images without scheme (news logo eg.)
        $images = [];
        // "/uploads/post/1.jpg"
        // $images[] = $this->logo;
        // You can add more images (if Post have a photo gallery etc.)

        // !important! You can return array of any elements(Objects eg. $this->images relation), because its elements
        // will be foreached and become as $image argument for $this->getSitemapImageLoc($image)

        return $images;
    }

    /**
     * @inheritdoc
     */
    public function getSitemapImageLoc($image, $lang = null)
    {
        // Return absolute url to each Post image
        // @see $image argument becomes from $this->getSitemapMaterialImages()
        return Yii::$app->urlManager->baseUrl . $image;
    }

    /**
     * @inheritdoc
     */
    public function getSitemapImageGeoLocation($image, $lang = null)
    {
        // Location name string, for example: "Limerick, Ireland"
        return null;
    }

    /**
     * @inheritdoc
     */
    public function getSitemapImageCaption($image, $lang = null)
    {
        // Image caption, simply use Post title
        return $this->post_title;
    }

    /**
     * @inheritdoc
     */
    public function getSitemapImageTitle($image, $lang = null)
    {
        // Image title, simply use Post title
        return $this->post_title;
    }

    /**
     * @inheritdoc
     */
    public function getSitemapImageLicense($image, $lang = null)
    {
        return null;
    }

    /* END OF GoogleImage INTERFACE */
    /* BEGIN OF GoogleAlternateLang INTERFACE */

    /**
     * @inheritdoc
     */
    public function getSitemapAlternateLinks()
    {
        // Generate altername links for all site language versions for this Post
        $buffer = [];

        foreach ($this->sitemapLanguages as $langCode) {
            $buffer[$langCode] = $this->getSitemapLoc($langCode);
            // or eg.: $buffer[$langCode] = Url::to(['post/view', 'id' => $this->id, 'lang' => $langCode]);
        }

        return $buffer;
    }

    /* END OF GoogleAlternateLang INTERFACE */
}