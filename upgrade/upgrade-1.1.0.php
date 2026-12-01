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

/**
 * Writes the defaults of the new settings and moves the order cut-off and delivery days to the
 * "Delivery" section of m4p_core, unless that section already has them.
 */
function upgrade_module_1_1_0(M4p_Homeintro $module): bool
{
    $shops = Shop::isFeatureActive() ? Shop::getCompleteListOfShopsID() : [null];
    $moved = ['M4P_HI_CUTOFF' => 'M4P_CORE_ORDER_CUTOFF', 'M4P_HI_DAYS' => 'M4P_CORE_DELIVERY_DAYS'];
    foreach ($shops as $shop) {
        $idShop = $shop === null ? null : (int) $shop;
        foreach ($moved as $own => $core) {
            $value = (string) Configuration::get($own, null, null, $idShop);
            if ($value !== '' && (string) Configuration::get($core, null, null, $idShop) === '') {
                Configuration::updateValue($core, $value, false, null, $idShop);
            }
        }
    }
    foreach (array_keys($moved) as $own) {
        Configuration::deleteByName($own);
    }

    return $module->installDefaults();
}
