<?php
/**
 * Guided Tours plugin for Craft CMS 5
 *
 * Interactive guided tours for the Craft CMS control panel
 *
 * @link      https://jorgeanzola.com
 * @copyright Copyright (c) 2025 jorgeanzola
 */

namespace jorgeanzola\guidedtours;

use Craft;
use craft\base\Model;
use craft\base\Plugin;
use craft\events\RegisterCpNavItemsEvent;
use craft\events\RegisterUrlRulesEvent;
use craft\events\TemplateEvent;
use craft\i18n\PhpMessageSource;
use craft\web\twig\variables\Cp;
use craft\web\UrlManager;
use craft\web\View;
use jorgeanzola\guidedtours\models\Settings;
use jorgeanzola\guidedtours\services\ToursService;
use yii\base\Event;

/**
 * Guided Tours plugin
 *
 * @author    jorgeanzola
 * @package   GuidedTours
 * @since     1.0.0
 *
 * @property ToursService $tours
 * @property Settings $settings
 */
class GuidedTours extends Plugin
{
    /**
     * @var GuidedTours
     */
    public static GuidedTours $plugin;

    /**
     * @inheritdoc
     */
    public string $schemaVersion = '1.0.0';

    /**
     * @inheritdoc
     */
    public bool $hasCpSettings = true;

    /**
     * @inheritdoc
     */
    public bool $hasCpSection = true;

    /**
     * @inheritdoc
     */
    public function init(): void
    {
        parent::init();
        self::$plugin = $this;

        // Set aliases
        Craft::setAlias('@jorgeanzola/guidedtours', $this->getBasePath());

        // Register translation category
        Craft::$app->i18n->translations['guided-tours'] = [
            'class' => PhpMessageSource::class,
            'sourceLanguage' => 'en',
            'basePath' => '@jorgeanzola/guidedtours/translations',
            'allowOverrides' => true,
        ];

        // Register services
        $this->setComponents([
            'tours' => ToursService::class,
        ]);

        // Register template path for CP templates
        Event::on(
            View::class,
            View::EVENT_REGISTER_CP_TEMPLATE_ROOTS,
            function (craft\events\RegisterTemplateRootsEvent $event) {
                $event->roots['guided-tours'] = $this->getBasePath() . '/templates';
            }
        );

        // Only run in CP context
        if (!Craft::$app->getRequest()->getIsCpRequest()) {
            return;
        }

        // Register CP routes
        Event::on(
            UrlManager::class,
            UrlManager::EVENT_REGISTER_CP_URL_RULES,
            function (RegisterUrlRulesEvent $event) {
                $event->rules['guided-tours'] = 'guided-tours/tours/index';
                $event->rules['guided-tours/start/<tourId:\w+>'] = 'guided-tours/tours/start';
                $event->rules['guided-tours/complete'] = 'guided-tours/tours/complete';
                $event->rules['guided-tours/reset/<tourId:\w+>'] = 'guided-tours/tours/reset';
                $event->rules['guided-tours/api/tours'] = 'guided-tours/tours/api-list';
                $event->rules['guided-tours/api/tour/<tourId:\w+>'] = 'guided-tours/tours/api-get';
            }
        );

        // Inject assets on every CP page
        Event::on(
            View::class,
            View::EVENT_BEFORE_RENDER_PAGE_TEMPLATE,
            function (TemplateEvent $event) {
                $this->injectAssets();
            }
        );

        Craft::info(
            Craft::t(
                'guided-tours',
                '{name} plugin loaded',
                ['name' => $this->name]
            ),
            __METHOD__
        );
    }

    /**
     * @inheritdoc
     */
    public function getCpNavItem(): ?array
    {
        $item = parent::getCpNavItem();
        $item['label'] = Craft::t('guided-tours', 'Help & Tours');
        $item['url'] = 'guided-tours';
        
        return $item;
    }

    /**
     * @inheritdoc
     */
    protected function createSettingsModel(): ?Model
    {
        return new Settings();
    }

    /**
     * @inheritdoc
     */
    protected function settingsHtml(): ?string
    {
        return Craft::$app->getView()->renderTemplate(
            'guided-tours/_settings',
            [
                'settings' => $this->getSettings(),
            ]
        );
    }

    /**
     * Inject CSS and JS assets into the CP
     */
    private function injectAssets(): void
    {
        if (!$this->getSettings()->enabled) {
            return;
        }

        $view = Craft::$app->getView();
        $baseUrl = Craft::$app->getAssetManager()->getPublishedUrl(
            '@jorgeanzola/guidedtours/resources',
            true
        );

        // Register Driver.js from CDN
        $view->registerCssFile('https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.css');
        $view->registerJsFile('https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.js.iife.js', [
            'position' => View::POS_HEAD,
        ]);

        // Register our custom styles and scripts
        $view->registerCssFile($baseUrl . '/css/guided-tours.css');
        $view->registerJsFile($baseUrl . '/js/guided-tours.js', [
            'depends' => [\craft\web\assets\cp\CpAsset::class],
        ]);

        // Pass data to JavaScript
        $currentUser = Craft::$app->getUser()->getIdentity();
        if (!$currentUser) {
            return;
        }

        $completedTours = $this->tours->getCompletedTours($currentUser->id);
        $autoStartTour = $this->tours->getAutoStartTour($currentUser->id);

        $view->registerJs(
            'window.GuidedTours = ' . json_encode([
                'baseUrl' => '/admin/guided-tours',
                'completedTours' => $completedTours,
                'autoStartTour' => $autoStartTour,
                'currentPage' => Craft::$app->getRequest()->getPathInfo(),
                'locale' => Craft::$app->language,
                'translations' => $this->getJsTranslations(),
            ]) . ';',
            View::POS_HEAD
        );
    }

    /**
     * Get translations for JavaScript
     */
    private function getJsTranslations(): array
    {
        return [
            'next' => Craft::t('guided-tours', 'Next'),
            'previous' => Craft::t('guided-tours', 'Previous'),
            'done' => Craft::t('guided-tours', 'Done'),
            'close' => Craft::t('guided-tours', 'Close'),
            'skip' => Craft::t('guided-tours', 'Skip Tour'),
            'stepOf' => Craft::t('guided-tours', 'Step {current} of {total}'),
        ];
    }
}
