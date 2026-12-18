<?php

/**
 * m4p_homeintro
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/M4pHomeintroSchedule.php';
require_once __DIR__ . '/classes/M4pHomeintroReorder.php';
require_once __DIR__ . '/classes/M4pHomeintroSeed.php';

use PrestaShop\PrestaShop\Adapter\Image\ImageRetriever;
use PrestaShop\PrestaShop\Adapter\Presenter\Product\ProductListingPresenter;
use PrestaShop\PrestaShop\Adapter\Product\PriceFormatter;
use PrestaShop\PrestaShop\Adapter\Product\ProductColorsRetriever;

class M4p_Homeintro extends Module
{
    public const TEXT_KEYS = [
        'M4P_HI_TITLE', 'M4P_HI_LEAD', 'M4P_HI_CTA1_LABEL', 'M4P_HI_CTA1_URL', 'M4P_HI_CTA2_LABEL', 'M4P_HI_CTA2_URL',
        'M4P_HI_GREETING', 'M4P_HI_LEAD_IN', 'M4P_HI_QUICK_LABEL', 'M4P_HI_QUICK_URL',
        'M4P_HI_BOARD_TITLE', 'M4P_HI_BOARD_ADD',
        'M4P_HI_LEAD_EMPTY', 'M4P_HI_EMPTY_TITLE', 'M4P_HI_EMPTY_TEXT', 'M4P_HI_EMPTY_LABEL', 'M4P_HI_EMPTY_URL',
        'M4P_HI_TITLE_B2C', 'M4P_HI_LEAD_B2C', 'M4P_HI_CTA1_LABEL_B2C', 'M4P_HI_CTA1_URL_B2C', 'M4P_HI_CTA2_LABEL_B2C', 'M4P_HI_CTA2_URL_B2C',
    ];
    public const SUBSTITUTE_SOURCES = ['category', 'accessories'];
    /** Defaults of the settings other than texts; the feature ids are looked up by name on install. */
    public const DEFAULTS = [
        'M4P_HI_ROWS' => 4,
        'M4P_HI_FACTS_SHOW' => 0,
        'M4P_HI_QUICK_SHOW' => 0,
        'M4P_HI_MANAGER_SHOW' => 1,
        'M4P_HI_PACK_FEATURE' => 0,
        'M4P_HI_UNIT_FEATURE' => 0,
        'M4P_HI_SUBST_COUNT' => 2,
        'M4P_HI_SUBST_SOURCE' => 'category',
        'M4P_HI_EMPTY_CATEGORIES' => '',
    ];
    public const CORE_MODULE = 'm4p_core';
    private const PAGE_ID = 'm4p-homeintro';
    private const SUBMIT = 'submitM4pHomeintro';
    private const DEFAULT_CUTOFF = '14:00';
    private const DEFAULT_DAYS = '1,2,3,4,5';

    public function __construct()
    {
        $this->name = 'm4p_homeintro';
        $this->tab = 'front_office_features';
        $this->version = '1.4.0';
        $this->author = 'Modules4Presta';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->trans('Home intro and reorder board', [], 'Modules.M4phomeintro.Admin');
        $this->description = $this->trans('The opening of the home page: a heading with calls to action for visitors, and for logged-in customers a greeting with their last order and its products as product cards, ready to add to the cart again.', [], 'Modules.M4phomeintro.Admin');
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => _PS_VERSION_];
    }

    public function isUsingNewTranslationSystem(): bool
    {
        return true;
    }

    public function install(): bool
    {
        return parent::install()
            && $this->registerHook(['displayHome', 'displayContentWrapperTop', 'actionFrontControllerSetMedia'])
            && $this->installDefaults()
            && M4pHomeintroSeed::run();
    }

    /** Writes the default of every setting that has no value yet; also run by the upgrade. */
    public function installDefaults(): bool
    {
        $defaults = self::DEFAULTS;
        $defaults['M4P_HI_PACK_FEATURE'] = $this->featureNamed(['opakowanie', 'packaging', 'pack']);
        $defaults['M4P_HI_UNIT_FEATURE'] = $this->featureNamed(['jednostka', 'unit']);
        foreach ($defaults as $key => $value) {
            if (Configuration::hasKey($key)) {
                continue;
            }
            if (!Configuration::updateValue($key, $value)) {
                return false;
            }
        }

        return true;
    }

    public function uninstall(): bool
    {
        foreach (array_merge(self::TEXT_KEYS, array_keys(self::DEFAULTS)) as $key) {
            Configuration::deleteByName($key);
        }

        return parent::uninstall();
    }

    // ---- Back office -------------------------------------------------------------------------

    public function getContent(): string
    {
        $alerts = [];
        if (Tools::isSubmit(self::SUBMIT)) {
            $error = $this->save();
            if ($error === '') {
                Tools::redirectAdmin($this->adminUrl(['saved' => 1]));
            }
            $alerts[] = ['type' => 'danger', 'text' => $error];
        } elseif (Tools::getValue('saved')) {
            $alerts[] = ['type' => 'success', 'text' => $this->trans('Settings saved.', [], 'Modules.M4phomeintro.Admin')];
        }

        $controller = $this->context->controller;
        $controller->addCSS($this->_path . 'views/css/m4p-admin.css?v=' . filemtime(__DIR__ . '/views/css/m4p-admin.css'), 'all');
        $controller->addJS($this->_path . 'views/js/m4p-admin.js?v=' . filemtime(__DIR__ . '/views/js/m4p-admin.js'));
        $this->context->smarty->assign('m4p_page', $this->adminPage($alerts));

        return $this->context->smarty->fetch(__DIR__ . '/views/templates/admin/m4p-admin/page.tpl');
    }

    private function adminUrl(array $params = []): string
    {
        return $this->context->link->getAdminLink('AdminModules', true, [], array_merge(['configure' => $this->name], $params));
    }

    /** Saves every setting; returns the error to show, or an empty string. */
    private function save(): string
    {
        $source = (string) Tools::getValue('M4P_HI_SUBST_SOURCE');
        if (!in_array($source, self::SUBSTITUTE_SOURCES, true)) {
            return $this->trans('Choose where the substitutes come from.', [], 'Modules.M4phomeintro.Admin');
        }

        foreach (self::TEXT_KEYS as $key) {
            $values = [];
            foreach (Language::getIDs(false) as $idLang) {
                $values[$idLang] = trim((string) Tools::getValue($key . '_' . $idLang));
            }
            Configuration::updateValue($key, $values);
        }
        $features = array_map('intval', array_column(Feature::getFeatures((int) $this->context->language->id), 'id_feature'));
        foreach (['M4P_HI_PACK_FEATURE', 'M4P_HI_UNIT_FEATURE'] as $key) {
            $idFeature = (int) Tools::getValue($key);
            Configuration::updateValue($key, in_array($idFeature, $features, true) ? $idFeature : 0);
        }
        Configuration::updateValue('M4P_HI_ROWS', max(1, min(12, (int) Tools::getValue('M4P_HI_ROWS'))));
        Configuration::updateValue('M4P_HI_FACTS_SHOW', (int) (bool) Tools::getValue('M4P_HI_FACTS_SHOW'));
        Configuration::updateValue('M4P_HI_QUICK_SHOW', (int) (bool) Tools::getValue('M4P_HI_QUICK_SHOW'));
        Configuration::updateValue('M4P_HI_MANAGER_SHOW', (int) (bool) Tools::getValue('M4P_HI_MANAGER_SHOW'));
        Configuration::updateValue('M4P_HI_SUBST_COUNT', max(0, min(10, (int) Tools::getValue('M4P_HI_SUBST_COUNT'))));
        Configuration::updateValue('M4P_HI_SUBST_SOURCE', $source);
        $checked = array_map('intval', array_keys(array_filter((array) Tools::getValue('M4P_HI_EMPTY_CATEGORIES', []))));
        $known = array_map('intval', array_column($this->categoryOptions(), 'id'));
        Configuration::updateValue('M4P_HI_EMPTY_CATEGORIES', implode(',', array_values(array_intersect($known, $checked))));

        return '';
    }

    /** @return mixed the posted value after a failed save, otherwise the stored one */
    private function formValue(string $key)
    {
        return Tools::isSubmit(self::SUBMIT) ? Tools::getValue($key) : $this->setting($key);
    }

    /** @return array<int, string> */
    private function formTexts(string $key): array
    {
        $values = [];
        foreach (Language::getIDs(false) as $idLang) {
            $values[$idLang] = Tools::isSubmit(self::SUBMIT) ? (string) Tools::getValue($key . '_' . $idLang) : (string) Configuration::get($key, $idLang);
        }

        return $values;
    }

    private function adminPage(array $alerts): array
    {
        $languages = [];
        foreach (Language::getLanguages(false) as $language) {
            $languages[] = ['id' => (int) $language['id_lang'], 'iso' => (string) $language['iso_code'], 'name' => (string) $language['name']];
        }
        $enabled = Module::isEnabled($this->name);
        $repository = 'https://github.com/modules4presta/' . $this->name;

        return [
            'id' => self::PAGE_ID,
            'action' => $this->adminUrl(),
            'submit_name' => self::SUBMIT,
            'lang_id' => (int) $this->context->language->id,
            'languages' => $languages,
            'header' => [
                'logo' => $this->_path . 'views/img/brand/m4p-free.svg',
                'mark' => 'HI',
                'name' => $this->displayName,
                'purpose' => $this->trans('A heading for visitors and, for logged-in customers, their last order to repeat, at the top of the home page.', [], 'Modules.M4phomeintro.Admin'),
                'version' => $this->version,
                'enabled' => $enabled,
                'status' => $enabled ? $this->trans('Enabled', [], 'Modules.M4phomeintro.Admin') : $this->trans('Disabled', [], 'Modules.M4phomeintro.Admin'),
                'update' => $this->updateState(),
                'links' => [
                    ['label' => $this->trans('Documentation', [], 'Modules.M4phomeintro.Admin'), 'url' => $repository . '#readme'],
                    ['label' => $this->trans('Changes', [], 'Modules.M4phomeintro.Admin'), 'url' => $repository . '/blob/main/CHANGELOG.md'],
                    ['label' => $this->trans('Help', [], 'Modules.M4phomeintro.Admin'), 'url' => $repository . '/issues'],
                ],
            ],
            'tiles' => $this->stateTiles(),
            'alerts' => $alerts,
            'tabs' => [
                ['id' => 'visitors', 'label' => $this->trans('Visitors', [], 'Modules.M4phomeintro.Admin'), 'cards' => $this->visitorCards()],
                ['id' => 'customers', 'label' => $this->trans('Logged-in customers', [], 'Modules.M4phomeintro.Admin'), 'cards' => $this->customerCards()],
                ['id' => 'behaviour', 'label' => $this->trans('Behaviour', [], 'Modules.M4phomeintro.Admin'), 'cards' => $this->behaviourCards()],
            ],
            'i18n' => [
                'state' => $this->trans('Module state', [], 'Modules.M4phomeintro.Admin'),
                'tasks' => $this->trans('Settings', [], 'Modules.M4phomeintro.Admin'),
                'changed' => $this->trans('Changed fields: %count%', [], 'Modules.M4phomeintro.Admin'),
                'saving' => $this->trans('Saving…', [], 'Modules.M4phomeintro.Admin'),
                'discard' => $this->trans('Discard changes', [], 'Modules.M4phomeintro.Admin'),
                'save' => $this->trans('Save changes', [], 'Modules.M4phomeintro.Admin'),
                'select_all' => $this->trans('Select all', [], 'Modules.M4phomeintro.Admin'),
                'selected' => $this->trans('Selected %checked% of %total%', [], 'Modules.M4phomeintro.Admin'),
                'field_language' => $this->trans('Field language', [], 'Modules.M4phomeintro.Admin'),
                'filled' => $this->trans('Filled in', [], 'Modules.M4phomeintro.Admin'),
                'empty' => $this->trans('Empty', [], 'Modules.M4phomeintro.Admin'),
                'empty_languages' => $this->trans('Empty languages: %count%', [], 'Modules.M4phomeintro.Admin'),
                'on' => $this->trans('Yes', [], 'Modules.M4phomeintro.Admin'),
                'off' => $this->trans('No', [], 'Modules.M4phomeintro.Admin'),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function textField(string $key, string $label, string $help = '', bool $long = false): array
    {
        return [
            'type' => $long ? 'ml_textarea' : 'ml_text', 'name' => $key, 'label' => $label, 'help' => $help,
            'value' => $this->formTexts($key), 'rows' => 3,
        ];
    }

    /** @return array<string, mixed> */
    private function switchField(string $key, string $label, string $help = ''): array
    {
        return ['type' => 'switch', 'name' => $key, 'label' => $label, 'help' => $help, 'value' => (int) (bool) $this->formValue($key)];
    }

    /** @return array<int, array<string, mixed>> */
    private function visitorCards(): array
    {
        return [
            [
                'title' => $this->trans('Heading for visitors', [], 'Modules.M4phomeintro.Admin'),
                'desc' => $this->trans('Shown to visitors who are not logged in. The title is the main heading of the home page.', [], 'Modules.M4phomeintro.Admin'),
                'fields' => [
                    $this->textField('M4P_HI_TITLE', $this->trans('Title', [], 'Modules.M4phomeintro.Admin'), $this->trans('Empty: the section is not shown to visitors. {cutoff} becomes the order cut-off.', [], 'Modules.M4phomeintro.Admin')),
                    $this->textField('M4P_HI_LEAD', $this->trans('Text under the title', [], 'Modules.M4phomeintro.Admin'), $this->trans('{cutoff} becomes the order cut-off.', [], 'Modules.M4phomeintro.Admin'), true),
                    $this->textField('M4P_HI_CTA1_LABEL', $this->trans('First button', [], 'Modules.M4phomeintro.Admin'), $this->trans('Empty: "Become a customer".', [], 'Modules.M4phomeintro.Admin')),
                    $this->textField('M4P_HI_CTA1_URL', $this->trans('First button address', [], 'Modules.M4phomeintro.Admin'), $this->trans('Empty: the registration page.', [], 'Modules.M4phomeintro.Admin')),
                    $this->textField('M4P_HI_CTA2_LABEL', $this->trans('Second button', [], 'Modules.M4phomeintro.Admin'), $this->trans('Empty: "Log in".', [], 'Modules.M4phomeintro.Admin')),
                    $this->textField('M4P_HI_CTA2_URL', $this->trans('Second button address', [], 'Modules.M4phomeintro.Admin'), $this->trans('Empty: the login page.', [], 'Modules.M4phomeintro.Admin')),
                ],
            ],
            [
                'title' => $this->trans('Consumer view', [], 'Modules.M4phomeintro.Admin'),
                'desc' => $this->trans('Shown instead of the texts above when the shop shows the consumer view (M4P – Shared settings, Sales model). An empty field takes the text above.', [], 'Modules.M4phomeintro.Admin'),
                'fields' => [
                    $this->textField('M4P_HI_TITLE_B2C', $this->trans('Title', [], 'Modules.M4phomeintro.Admin'), $this->trans('{cutoff} becomes the order cut-off.', [], 'Modules.M4phomeintro.Admin')),
                    $this->textField('M4P_HI_LEAD_B2C', $this->trans('Text under the title', [], 'Modules.M4phomeintro.Admin'), $this->trans('{cutoff} becomes the order cut-off.', [], 'Modules.M4phomeintro.Admin'), true),
                    $this->textField('M4P_HI_CTA1_LABEL_B2C', $this->trans('First button', [], 'Modules.M4phomeintro.Admin')),
                    $this->textField('M4P_HI_CTA1_URL_B2C', $this->trans('First button address', [], 'Modules.M4phomeintro.Admin')),
                    $this->textField('M4P_HI_CTA2_LABEL_B2C', $this->trans('Second button', [], 'Modules.M4phomeintro.Admin')),
                    $this->textField('M4P_HI_CTA2_URL_B2C', $this->trans('Second button address', [], 'Modules.M4phomeintro.Admin')),
                ],
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function customerCards(): array
    {
        $checked = $this->emptyCategoryIds();
        $categories = array_map(static function (array $category) use ($checked): array {
            return ['name' => 'M4P_HI_EMPTY_CATEGORIES[' . $category['id'] . ']', 'label' => $category['name'], 'checked' => in_array($category['id'], $checked, true)];
        }, $this->categoryOptions());

        return [
            [
                'title' => $this->trans('Greeting', [], 'Modules.M4phomeintro.Admin'),
                'desc' => $this->trans('Logged-in customers see a greeting, a link to their last order, the account manager and the products of that order, ready to add to the cart again, above the home page content and the slider.', [], 'Modules.M4phomeintro.Admin'),
                'fields' => [
                    $this->textField('M4P_HI_GREETING', $this->trans('Greeting', [], 'Modules.M4phomeintro.Admin'), $this->trans('Empty: "Good morning". {delivery} becomes the delivery day, {cutoff} the order cut-off.', [], 'Modules.M4phomeintro.Admin')),
                    $this->textField('M4P_HI_LEAD_IN', $this->trans('Text under the greeting', [], 'Modules.M4phomeintro.Admin'), $this->trans('Shown when no price changed and every product of the last order is available; otherwise the text lists those products.', [], 'Modules.M4phomeintro.Admin'), true),
                    $this->textField('M4P_HI_QUICK_LABEL', $this->trans('Quick order button', [], 'Modules.M4phomeintro.Admin'), $this->trans('Empty: "Quick order".', [], 'Modules.M4phomeintro.Admin')),
                    $this->textField('M4P_HI_QUICK_URL', $this->trans('Quick order button address', [], 'Modules.M4phomeintro.Admin'), $this->trans('Empty: the cart page with adding products from a file and by EAN code.', [], 'Modules.M4phomeintro.Admin')),
                ],
            ],
            [
                'title' => $this->trans('Last order list', [], 'Modules.M4phomeintro.Admin'),
                'desc' => $this->trans('The products of the customer\'s last order as product cards at today\'s prices, with the quantity of that order in the quantity field.', [], 'Modules.M4phomeintro.Admin'),
                'fields' => [
                    $this->textField('M4P_HI_BOARD_TITLE', $this->trans('Heading', [], 'Modules.M4phomeintro.Admin'), $this->trans('Empty: "As last time".', [], 'Modules.M4phomeintro.Admin')),
                    $this->textField('M4P_HI_BOARD_ADD', $this->trans('Add to cart button', [], 'Modules.M4phomeintro.Admin'), $this->trans('Adds every available product of the order. Empty: "Add available to the cart".', [], 'Modules.M4phomeintro.Admin')),
                ],
            ],
            [
                'title' => $this->trans('Customer without orders', [], 'Modules.M4phomeintro.Admin'),
                'desc' => $this->trans('Shown in place of the last order list until the customer places the first order.', [], 'Modules.M4phomeintro.Admin'),
                'fields' => [
                    $this->textField('M4P_HI_LEAD_EMPTY', $this->trans('Text under the greeting', [], 'Modules.M4phomeintro.Admin'), $this->trans('Empty: "The account is ready for ordering. The products of the first order will appear here, ready to add again."', [], 'Modules.M4phomeintro.Admin'), true),
                    $this->textField('M4P_HI_EMPTY_TITLE', $this->trans('Heading', [], 'Modules.M4phomeintro.Admin'), $this->trans('Empty: "No orders yet".', [], 'Modules.M4phomeintro.Admin')),
                    $this->textField('M4P_HI_EMPTY_TEXT', $this->trans('Text', [], 'Modules.M4phomeintro.Admin'), $this->trans('Empty: "Most customers start from a category or from the search with the product reference."', [], 'Modules.M4phomeintro.Admin'), true),
                    $this->textField('M4P_HI_EMPTY_LABEL', $this->trans('Main button', [], 'Modules.M4phomeintro.Admin'), $this->trans('Empty: "Go to the catalogue".', [], 'Modules.M4phomeintro.Admin')),
                    $this->textField('M4P_HI_EMPTY_URL', $this->trans('Main button address', [], 'Modules.M4phomeintro.Admin'), $this->trans('Empty: the top category of the shop.', [], 'Modules.M4phomeintro.Admin')),
                    [
                        'type' => 'checklist', 'label' => $this->trans('Category buttons', [], 'Modules.M4phomeintro.Admin'), 'items' => $categories,
                        'help' => $this->trans('Shown next to the main button, in the order of the menu.', [], 'Modules.M4phomeintro.Admin'),
                    ],
                ],
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function behaviourCards(): array
    {
        $features = [['value' => 0, 'label' => $this->trans('Do not show', [], 'Modules.M4phomeintro.Admin')]];
        foreach (Feature::getFeatures((int) $this->context->language->id) as $feature) {
            $features[] = ['value' => (int) $feature['id_feature'], 'label' => (string) $feature['name']];
        }

        return [
            [
                'title' => $this->trans('Greeting', [], 'Modules.M4phomeintro.Admin'),
                'desc' => $this->trans('What a logged-in customer sees next to the greeting.', [], 'Modules.M4phomeintro.Admin'),
                'layout' => 'rows',
                'fields' => [
                    $this->switchField('M4P_HI_FACTS_SHOW', $this->trans('Show the delivery day and the time left to order', [], 'Modules.M4phomeintro.Admin'), $this->scheduleSummary()),
                    $this->switchField('M4P_HI_QUICK_SHOW', $this->trans('Show the quick order button', [], 'Modules.M4phomeintro.Admin')),
                    $this->switchField('M4P_HI_MANAGER_SHOW', $this->trans('Show the account manager', [], 'Modules.M4phomeintro.Admin')),
                ],
            ],
            [
                'title' => $this->trans('Last order list', [], 'Modules.M4phomeintro.Admin'),
                'layout' => 'rows',
                'fields' => [
                    [
                        'type' => 'number', 'name' => 'M4P_HI_ROWS', 'value' => $this->formValue('M4P_HI_ROWS'), 'min' => 1, 'max' => 12,
                        'label' => $this->trans('Product cards', [], 'Modules.M4phomeintro.Admin'),
                        'help' => $this->trans('From 1 to 12. The rest of the order is on the order page, linked next to the heading.', [], 'Modules.M4phomeintro.Admin'),
                    ],
                    [
                        'type' => 'select', 'name' => 'M4P_HI_PACK_FEATURE', 'value' => (int) $this->formValue('M4P_HI_PACK_FEATURE'), 'options' => $features,
                        'label' => $this->trans('Packaging under the product name', [], 'Modules.M4phomeintro.Admin'),
                        'help' => $this->trans('The product feature whose value is shown under the name, e.g. "box of 12".', [], 'Modules.M4phomeintro.Admin'),
                    ],
                    [
                        'type' => 'select', 'name' => 'M4P_HI_UNIT_FEATURE', 'value' => (int) $this->formValue('M4P_HI_UNIT_FEATURE'), 'options' => $features,
                        'label' => $this->trans('Unit under the price', [], 'Modules.M4phomeintro.Admin'),
                        'help' => $this->trans('The product feature whose value is shown as "per …" under the price.', [], 'Modules.M4phomeintro.Admin'),
                    ],
                    [
                        'type' => 'number', 'name' => 'M4P_HI_SUBST_COUNT', 'value' => $this->formValue('M4P_HI_SUBST_COUNT'), 'min' => 0, 'max' => 10,
                        'label' => $this->trans('Substitutes', [], 'Modules.M4phomeintro.Admin'),
                        'help' => $this->trans('How many products to suggest in place of the ones out of the offer. 0: none.', [], 'Modules.M4phomeintro.Admin'),
                    ],
                    [
                        'type' => 'select', 'name' => 'M4P_HI_SUBST_SOURCE', 'value' => (string) $this->formValue('M4P_HI_SUBST_SOURCE'),
                        'label' => $this->trans('Substitutes come from', [], 'Modules.M4phomeintro.Admin'),
                        'help' => $this->trans('Where to look for products in place of a missing one.', [], 'Modules.M4phomeintro.Admin'),
                        'options' => [
                            ['value' => 'category', 'label' => $this->trans('The same main category', [], 'Modules.M4phomeintro.Admin')],
                            ['value' => 'accessories', 'label' => $this->trans('Related products', [], 'Modules.M4phomeintro.Admin')],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Update line of the header from m4p_core's update check; null hides it when m4p_core is not there.
     *
     * @return array{type: string, label: string, url: string}|null
     */
    private function updateState(): ?array
    {
        if (!Module::isEnabled(self::CORE_MODULE)) {
            return null;
        }
        Module::getInstanceByName(self::CORE_MODULE);
        if (!class_exists('M4pCoreUpdates')) {
            return null;
        }
        foreach (M4pCoreUpdates::components() as $row) {
            if ($row['theme'] || $row['name'] !== $this->name) {
                continue;
            }
            if ($row['state'] === M4pCoreUpdates::STATE_UPDATE) {
                return ['type' => 'info', 'label' => $this->trans('Version %version% available', ['%version%' => $row['available']], 'Modules.M4phomeintro.Admin'), 'url' => (string) $row['url']];
            }
            if ($row['state'] === M4pCoreUpdates::STATE_CURRENT) {
                return ['type' => 'success', 'label' => $this->trans('Up to date', [], 'Modules.M4phomeintro.Admin'), 'url' => ''];
            }
        }

        return ['type' => 'neutral', 'label' => $this->trans('Updates: not checked', [], 'Modules.M4phomeintro.Admin'), 'url' => ''];
    }

    /** @return array<int, array<string, mixed>> */
    private function stateTiles(): array
    {
        $titled = trim((string) Configuration::get('M4P_HI_TITLE', (int) Configuration::get('PS_LANG_DEFAULT'))) !== '';
        $substitutes = (int) $this->setting('M4P_HI_SUBST_COUNT');
        $info = $this->trans('Information', [], 'Modules.M4phomeintro.Admin');

        return [
            [
                'label' => $this->trans('Heading for visitors', [], 'Modules.M4phomeintro.Admin'),
                'value' => $titled ? $this->trans('Shown', [], 'Modules.M4phomeintro.Admin') : $this->trans('Hidden', [], 'Modules.M4phomeintro.Admin'),
                'state' => $titled ? 'ok' : 'warning',
                'state_label' => $titled ? $this->trans('Fine', [], 'Modules.M4phomeintro.Admin') : $this->trans('Visitors do not see the section', [], 'Modules.M4phomeintro.Admin'),
                'note' => $titled ? '' : $this->trans('Fill in the title on the Visitors tab', [], 'Modules.M4phomeintro.Admin'),
            ],
            [
                'label' => $this->trans('Product cards', [], 'Modules.M4phomeintro.Admin'), 'value' => (int) $this->setting('M4P_HI_ROWS'),
                'state' => 'ok', 'state_label' => $info,
            ],
            [
                'label' => $this->trans('Substitutes', [], 'Modules.M4phomeintro.Admin'),
                'value' => $substitutes > 0 ? $substitutes : $this->trans('Off', [], 'Modules.M4phomeintro.Admin'),
                'state' => $substitutes > 0 ? 'ok' : 'empty', 'state_label' => $info,
            ],
            [
                'label' => $this->trans('Order cut-off', [], 'Modules.M4phomeintro.Admin'), 'value' => $this->cutoff(),
                'url' => $this->coreSettingsUrl(), 'state' => 'ok', 'state_label' => $info,
            ],
        ];
    }

    /** @return array<int, array{id: int, name: string}> active categories right below the top one, in menu order */
    private function categoryOptions(): array
    {
        $root = (int) Configuration::get('PS_HOME_CATEGORY');
        $rows = Db::getInstance()->executeS(
            (new DbQuery())
                ->select('c.id_category, cl.name')
                ->from('category', 'c')
                ->innerJoin('category_shop', 'cs', 'cs.id_category = c.id_category AND cs.id_shop = ' . (int) $this->context->shop->id)
                ->innerJoin('category_lang', 'cl', 'cl.id_category = c.id_category AND cl.id_shop = cs.id_shop AND cl.id_lang = ' . (int) $this->context->language->id)
                ->where('c.active = 1')
                ->where('c.id_parent = ' . $root)
                ->orderBy('cs.position ASC'),
        ) ?: [];

        return array_map(static function (array $row): array {
            return ['id' => (int) $row['id_category'], 'name' => (string) $row['name']];
        }, $rows);
    }

    /** @return int[] */
    private function emptyCategoryIds(): array
    {
        return array_values(array_filter(array_map('intval', explode(',', (string) $this->setting('M4P_HI_EMPTY_CATEGORIES')))));
    }

    // ---- Front office ------------------------------------------------------------------------

    public function hookActionFrontControllerSetMedia(): void
    {
        if (($this->context->controller->php_self ?? '') !== 'index') {
            return;
        }
        $base = 'modules/' . $this->name . '/views/';
        $this->context->controller->registerStylesheet('m4p-homeintro', $base . 'css/front.css', [
            'media' => 'all', 'priority' => 150, 'version' => (string) filemtime(__DIR__ . '/views/css/front.css'),
        ]);
        if (!$this->context->customer->isLogged()) {
            return;
        }
        // In the head with defer: the theme may delay bottom scripts until the first interaction.
        $this->context->controller->registerJavascript('m4p-homeintro', $base . 'js/front.js', [
            'position' => 'head', 'priority' => 150, 'attributes' => 'defer', 'version' => (string) filemtime(__DIR__ . '/views/js/front.js'),
        ]);
    }

    /** Visitors: the heading among the home page sections, after the slider when the module follows it. */
    public function hookDisplayHome(): string
    {
        return $this->isCustomer() ? '' : $this->renderVisitor();
    }

    /** Logged-in customers: the greeting and the last order above the home page content, so above the slider. */
    public function hookDisplayContentWrapperTop(): string
    {
        if (($this->context->controller->php_self ?? '') !== 'index' || !$this->isCustomer()) {
            return '';
        }

        return $this->renderCustomer($this->context->customer);
    }

    private function isCustomer(): bool
    {
        $customer = $this->context->customer;

        return Validate::isLoadedObject($customer) && $customer->isLogged();
    }

    private function renderVisitor(): string
    {
        $title = $this->visitorText('M4P_HI_TITLE');
        if ($title === '') {
            return '';
        }
        $cutoff = ['{cutoff}' => $this->cutoff()];
        $link = $this->context->link;
        $this->context->smarty->assign('m4pIntro', [
            'logged' => false,
            'title' => strtr($title, $cutoff),
            'lead' => strtr($this->visitorText('M4P_HI_LEAD'), $cutoff),
            'actions' => [
                [
                    'label' => $this->visitorText('M4P_HI_CTA1_LABEL') ?: $this->trans('Become a customer', [], 'Modules.M4phomeintro.Shop'),
                    'url' => $this->visitorText('M4P_HI_CTA1_URL') ?: $link->getPageLink('registration', true),
                    'primary' => true,
                ],
                [
                    'label' => $this->visitorText('M4P_HI_CTA2_LABEL') ?: $this->trans('Log in', [], 'Modules.M4phomeintro.Shop'),
                    'url' => $this->visitorText('M4P_HI_CTA2_URL') ?: $link->getPageLink('authentication', true),
                    'primary' => false,
                ],
            ],
        ]);

        return $this->display(__FILE__, 'views/templates/hook/intro.tpl');
    }

    /**
     * Visitor text of the consumer view (sales model of m4p_core) when it is filled in, the company one otherwise.
     */
    private function visitorText(string $key): string
    {
        $consumerText = $this->consumerView() ? $this->text($key . '_B2C') : '';

        return $consumerText !== '' ? $consumerText : $this->text($key);
    }

    private function consumerView(): bool
    {
        return Module::isEnabled(self::CORE_MODULE) && Module::getInstanceByName(self::CORE_MODULE) && class_exists('M4pCoreShopMode')
            && M4pCoreShopMode::isB2c($this->context);
    }

    private function renderCustomer(Customer $customer): string
    {
        $now = new DateTimeImmutable('now');
        $schedule = new M4pHomeintroSchedule($this->cutoff(), $this->days());
        $deadline = $schedule->deadline($now);
        $delivery = $schedule->delivery($deadline);
        $dayNames = M4pHomeintroSchedule::dayNames($this);
        $deliveryLabel = $this->dayLabel($delivery, $dayNames);

        $greeting = $this->text('M4P_HI_GREETING') ?: $this->trans('Good morning', [], 'Modules.M4phomeintro.Shop');
        $greeting = strtr($greeting, ['{delivery}' => $deliveryLabel, '{cutoff}' => $this->cutoff()]);

        $reorder = new M4pHomeintroReorder($this->context, (int) $this->setting('M4P_HI_PACK_FEATURE'), (int) $this->setting('M4P_HI_UNIT_FEATURE'));
        $order = $reorder->lastOrder((int) $customer->id);
        $net = (int) Product::getTaxCalculationMethod((int) $customer->id) === PS_TAX_EXC;
        $lines = $order ? $reorder->lines($order, $net) : [];
        $currency = $order ? new Currency((int) $order->id_currency) : $this->context->currency;
        $locale = $this->context->getCurrentLocale();
        $quickOrder = $this->setting('M4P_HI_QUICK_SHOW') ? ($this->text('M4P_HI_QUICK_URL') ?: $this->quickOrderUrl()) : '';
        $substituteSource = (string) $this->setting('M4P_HI_SUBST_SOURCE');
        $cards = $this->cards($lines, $reorder, $substituteSource);

        $this->context->smarty->assign('m4pIntro', [
            'logged' => true,
            'theme_icons' => $this->context->smarty->templateExists('_partials/icon.tpl'),
            'title' => $greeting,
            'lead' => $order ? $this->text('M4P_HI_LEAD_IN') : ($this->text('M4P_HI_LEAD_EMPTY')
                ?: $this->trans('The account is ready for ordering. The products of the first order will appear here, ready to add again.', [], 'Modules.M4phomeintro.Shop')),
            'changed' => array_values(array_filter($lines, static function (array $line): bool {
                return $line['available'] && $line['price_changed'];
            })),
            'unavailable' => array_values(array_filter($lines, static function (array $line): bool {
                return !$line['available'];
            })),
            'substitutes' => $reorder->substitutes($lines, (int) $this->setting('M4P_HI_SUBST_COUNT'), $substituteSource),
            'quick_order' => $quickOrder,
            'quick_order_label' => $this->text('M4P_HI_QUICK_LABEL') ?: $this->trans('Quick order', [], 'Modules.M4phomeintro.Shop'),
            'board_title' => $this->text('M4P_HI_BOARD_TITLE') ?: $this->trans('As last time', [], 'Modules.M4phomeintro.Shop'),
            'board_add' => $this->text('M4P_HI_BOARD_ADD') ?: $this->trans('Add available to the cart', [], 'Modules.M4phomeintro.Shop'),
            'manager' => $this->setting('M4P_HI_MANAGER_SHOW') ? $reorder->manager((int) $customer->id) : null,
            'facts' => $this->setting('M4P_HI_FACTS_SHOW') ? [
                'company' => trim((string) $customer->company) ?: trim($customer->firstname . ' ' . $customer->lastname),
                'delivery' => $deliveryLabel,
                'deadline' => $deadline->getTimestamp() * 1000,
                'time_left' => $schedule->timeLeft($now, $deadline),
                'last_total' => $order ? $locale->formatPrice($net ? (float) $order->total_paid_tax_excl : (float) $order->total_paid_tax_incl, $currency->iso_code) : '',
            ] : null,
            'order' => $order ? [
                'reference' => $order->reference,
                'date' => Tools::displayDate($order->date_add),
                'url' => $this->context->link->getPageLink('order-detail', true, null, ['id_order' => (int) $order->id]),
            ] : null,
            'empty' => $order ? null : $this->emptyState(),
            'cards' => $cards,
            'lines' => $lines,
            'orderable' => array_values(array_filter($lines, static function (array $line): bool {
                return $line['available'];
            })),
            'net' => $net,
            'cart_url' => $this->context->link->getPageLink('cart', true),
            'token' => Tools::getToken(false),
        ]);

        return $this->display(__FILE__, 'views/templates/hook/intro.tpl');
    }

    /**
     * The lines of the last order whose product is still in the catalogue, presented like a product list of the
     * theme, each with "m4p_reorder": the quantity of that order, the price then and a substitute when unavailable.
     *
     * @param array<int, array<string, mixed>> $lines
     *
     * @return array<int, mixed> presented products
     */
    private function cards(array $lines, M4pHomeintroReorder $reorder, string $substituteSource): array
    {
        $shown = array_slice(array_values(array_filter($lines, static function (array $line): bool {
            return $line['exists'];
        })), 0, max(1, (int) $this->setting('M4P_HI_ROWS')));
        if ($shown === []) {
            return [];
        }
        $assembler = new ProductAssembler($this->context);
        $presenter = new ProductListingPresenter(
            new ImageRetriever($this->context->link),
            $this->context->link,
            new PriceFormatter(),
            new ProductColorsRetriever(),
            $this->context->getTranslator(),
        );
        $settings = (new ProductPresenterFactory($this->context))->getPresentationSettings();

        $cards = [];
        foreach ($shown as $line) {
            $row = $assembler->assembleProduct(['id_product' => $line['id_product'], 'id_product_attribute' => $line['id_product_attribute']]);
            if (empty($row['id_product'])) {
                continue;
            }
            $card = $presenter->present($settings, $row, $this->context->language);
            $card['m4p_reorder'] = [
                'quantity' => (int) $line['quantity'],
                'minimal_quantity' => (int) $line['minimal_quantity'],
                'available' => (bool) $line['available'],
                'ordered_price' => (string) $line['ordered_price_label'],
                'substitute' => $line['available'] ? null : $reorder->substituteFor($line, $lines, $substituteSource),
            ];
            $cards[] = $card;
        }

        return $cards;
    }

    /** @return array{title: string, text: string, label: string, url: string, categories: array<int, array{name: string, url: string}>} */
    private function emptyState(): array
    {
        $idLang = (int) $this->context->language->id;
        $categories = [];
        foreach ($this->emptyCategoryIds() as $idCategory) {
            $category = new Category($idCategory, $idLang);
            if (Validate::isLoadedObject($category) && $category->active) {
                $categories[] = ['name' => (string) $category->name, 'url' => $this->context->link->getCategoryLink($category)];
            }
        }

        return [
            'title' => $this->text('M4P_HI_EMPTY_TITLE') ?: $this->trans('No orders yet', [], 'Modules.M4phomeintro.Shop'),
            'text' => $this->text('M4P_HI_EMPTY_TEXT') ?: $this->trans('Most customers start from a category or from the search with the product reference.', [], 'Modules.M4phomeintro.Shop'),
            'label' => $this->text('M4P_HI_EMPTY_LABEL') ?: $this->trans('Go to the catalogue', [], 'Modules.M4phomeintro.Shop'),
            'url' => $this->text('M4P_HI_EMPTY_URL') ?: $this->context->link->getCategoryLink((int) Configuration::get('PS_HOME_CATEGORY')),
            'categories' => $categories,
        ];
    }

    /**
     * @param array<int, string> $dayNames
     */
    private function dayLabel(DateTimeImmutable $day, array $dayNames): string
    {
        return $dayNames[(int) $day->format('N')] . ' ' . $day->format('j.m');
    }

    private function text(string $key): string
    {
        return trim((string) Configuration::get($key, (int) $this->context->language->id));
    }

    /** @return mixed the stored value, or the default of a setting never saved */
    private function setting(string $key)
    {
        $value = Configuration::get($key);

        return $value === false || $value === null ? self::DEFAULTS[$key] : $value;
    }

    /**
     * The cart page, which opens with the import from a file; at the EAN code field when m4p_addbyean
     * shows it, which it does only with a license key.
     */
    private function quickOrderUrl(): string
    {
        $cart = $this->context->link->getPageLink('cart', true, null, ['action' => 'show']);
        if (Module::isEnabled('m4p_addtocartfromfile') && (int) Configuration::get('M4P_ADDTOCARTFROMFILE_ACTIVE')) {
            return $cart . '#m4p-quick-order';
        }
        $eanField = Module::isEnabled('m4p_addbyean') && (string) Configuration::get('m4p_addbyean_license_key') !== '';

        return $eanField ? $cart . '#m4p_addbyean' : $cart;
    }

    /** A value of the "Delivery" section of m4p_core, empty without that module. */
    private function coreSetting(string $key): string
    {
        return Module::isEnabled(self::CORE_MODULE) ? trim((string) Configuration::get('M4P_CORE_' . $key)) : '';
    }

    private function cutoff(): string
    {
        $cutoff = $this->coreSetting('ORDER_CUTOFF');

        return preg_match('/^([01]?\d|2[0-3]):[0-5]\d$/', $cutoff) ? $cutoff : self::DEFAULT_CUTOFF;
    }

    /** @return int[] ISO weekdays, 1 = Monday */
    private function days(): array
    {
        $days = array_values(array_intersect(range(1, 7), array_map('intval', explode(',', $this->coreSetting('DELIVERY_DAYS')))));

        return $days ?: array_map('intval', explode(',', self::DEFAULT_DAYS));
    }

    /** The cut-off and the delivery days in force and where they are set. */
    private function scheduleSummary(): string
    {
        $summary = $this->trans('Now: orders until %cutoff%, deliveries on %days%.', [
            '%cutoff%' => $this->cutoff(),
            '%days%' => implode(', ', array_intersect_key(M4pHomeintroSchedule::dayNames($this), array_flip($this->days()))),
        ], 'Modules.M4phomeintro.Admin');
        if ($this->coreSettingsUrl() === '') {
            return $summary . ' ' . $this->trans('Set in the M4P Core module, which is not enabled in this shop, so the defaults apply.', [], 'Modules.M4phomeintro.Admin');
        }

        return $summary . ' ' . $this->trans('Change in M4P > Shared settings > Delivery.', [], 'Modules.M4phomeintro.Admin');
    }

    /** The delivery section of m4p_core's settings, empty without that module. */
    private function coreSettingsUrl(): string
    {
        if (!Module::isEnabled(self::CORE_MODULE) || !Tab::getIdFromClassName('AdminM4pCoreSettings')) {
            return '';
        }

        return $this->context->link->getAdminLink('AdminM4pCoreSettings', true, [], ['section' => 'delivery']);
    }

    /**
     * The first product feature whose name matches one of the given ones in any language.
     *
     * @param string[] $names lower-case
     */
    private function featureNamed(array $names): int
    {
        $rows = Db::getInstance()->executeS('SELECT `id_feature`, `name` FROM `' . _DB_PREFIX_ . 'feature_lang` ORDER BY `id_feature`') ?: [];
        foreach ($names as $name) {
            foreach ($rows as $row) {
                if (mb_strtolower(trim((string) $row['name'])) === $name) {
                    return (int) $row['id_feature'];
                }
            }
        }

        return 0;
    }
}
